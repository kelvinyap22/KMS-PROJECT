<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pertanyaan;

class ValidatorController extends Controller
{
    // Memastikan hanya role Validator yang bisa mengakses
    private function checkValidator()
{
    abort_unless(
        auth()->check() &&
        auth()->user()->role_id == 2,
        403,
        'Anda tidak memiliki akses ke halaman Validator.'
    );
}

    // Menampilkan daftar pertanyaan yang menunggu validasi
    public function index()
    {
        $this->checkValidator();

        $pertanyaans = Pertanyaan::with(['kategori', 'creator', 'reviewer'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        return view('validator.index', compact('pertanyaans'));
    }

    // Menyetujui pertanyaan dan jawaban dengan validasi kemiripan
    public function approve(Request $request, Pertanyaan $pertanyaan)
    {
        $this->checkValidator();

        if ($pertanyaan->status !== 'pending') {
            return back()->with('error', 'Pertanyaan ini sudah diperiksa.');
        }

        // ========================================
        // AUTO-REJECT: Kemiripan > 80% langsung ditolak tanpa opsi override
        // ========================================
        $autoCheckSimilar = $this->findSimilarQuestions(
            $pertanyaan->pertanyaan,
            $pertanyaan->id
        );

        $hasVerySimilar = $autoCheckSimilar->contains(function ($item) {
            return $item['similarity'] > 80;
        });

        if ($hasVerySimilar) {
            $pertanyaan->update([
                'status'         => 'rejected',
                'reviewed_by'    => auth()->id(),
                'reviewed_at'    => now(),
                'catatan_review' => 'Ditolak otomatis: kemiripan pertanyaan melebihi 80%.',
            ]);

            return back()->with('error', 'Pertanyaan ditolak secara otomatis karena kemiripan dengan pertanyaan yang sudah ada melebihi 80%.');
        }
        // ========================================

        // Periksa kemiripan sebelum menyetujui & mempublikasikan
        // Pemeriksaan dilewati jika Validator sudah memilih Tetap Setujui & Publikasikan
        if (!$request->boolean('force_approve')) {
            $similarQuestions = $this->findSimilarQuestions(
                $pertanyaan->pertanyaan,
                $pertanyaan->id
            );

            if ($similarQuestions->isNotEmpty()) {
                return back()
                    ->with('similar_validation', [
                        'pertanyaan_id' => $pertanyaan->id,
                        'pertanyaan' => $pertanyaan->pertanyaan,
                        'kategori' => $pertanyaan->kategori->nama ?? 'Umum',
                        'similar_questions' => $similarQuestions->toArray(),
                    ])
                    ->with('warning', 'Ditemukan pertanyaan yang mirip. Periksa terlebih dahulu sebelum menyetujui & mempublikasikan.');
            }
        }

        $pertanyaan->update([
            'status' => 'published',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'catatan_review' => null,
        ]);

        return back()->with('success', 'Pertanyaan dan jawaban berhasil disetujui dan dipublikasikan.');
    }

    // ========================================
    // DETEKSI KEMIRIPAN PERTANYAAN
    // ========================================

    private function findSimilarQuestions($newQuestion, $excludeId = null)
    {
        // Ambil pertanyaan yang sudah ada.
        // Pertanyaan berstatus rejected dan pertanyaan yang sedang diperiksa tidak ikut dibandingkan.
        $existingQuestions = Pertanyaan::where('status', '!=', 'rejected')
            ->when($excludeId !== null, function ($query) use ($excludeId) {
                $query->where('id', '!=', $excludeId);
            })
            ->get(['id', 'pertanyaan', 'status']);

        if ($existingQuestions->isEmpty()) {
            return collect();
        }

        // Gabungkan pertanyaan yang diperiksa dengan seluruh pertanyaan lama
        $documents = collect([$newQuestion])
            ->concat($existingQuestions->pluck('pertanyaan'));

        // Ubah seluruh pertanyaan menjadi token
        $tokenizedDocuments = $documents->map(function ($question) {
            return $this->tokenizeQuestion($question);
        });

        // Hitung document frequency setiap kata
        $documentFrequency = [];

        foreach ($tokenizedDocuments as $tokens) {
            foreach (array_unique($tokens) as $token) {
                $documentFrequency[$token] =
                    ($documentFrequency[$token] ?? 0) + 1;
            }
        }

        $totalDocuments = $tokenizedDocuments->count();

        // Hitung IDF
        $idf = [];

        foreach ($documentFrequency as $word => $frequency) {
            $idf[$word] = log(
                ($totalDocuments + 1) / ($frequency + 1)
            ) + 1;
        }

        // Buat vektor pertanyaan yang diperiksa
        $newVector = $this->buildTfIdfVector(
            $tokenizedDocuments[0],
            $idf
        );

        $results = [];

        foreach ($existingQuestions as $index => $existing) {
            $existingVector = $this->buildTfIdfVector(
                $tokenizedDocuments[$index + 1],
                $idf
            );

            $similarity = $this->cosineSimilarity(
                $newVector,
                $existingVector
            );

            // Ambang batas kemiripan 40%
            if ($similarity >= 0.40) {
                $results[] = [
                    'id' => $existing->id,
                    'pertanyaan' => $existing->pertanyaan,
                    'status' => $existing->status,
                    'similarity' => round($similarity * 100),
                ];
            }
        }

        // Urutkan dari yang paling mirip
        return collect($results)
            ->sortByDesc('similarity')
            ->take(3)
            ->values();
    }

    // ========================================
    // NORMALISASI DAN TOKENISASI
    // ========================================

    private function tokenizeQuestion($question)
    {
        $question = mb_strtolower($question, 'UTF-8');

        // Hilangkan tanda baca
        $question = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $question);

        $words = preg_split('/\s+/u', trim($question));

        // Kata umum yang tidak terlalu berpengaruh
        $stopWords = [
            'bagaimana', 'cara', 'apa', 'apakah',
            'siapa', 'kapan', 'dimana', 'di', 'ke',
            'dari', 'yang', 'dan', 'atau', 'untuk',
            'dengan', 'pada', 'dalam', 'adalah',
            'itu', 'ini', 'sudah', 'akan', 'bisa',
            'kah', 'mengapa', 'bisakah', 'dapat',
            'saya', 'kami', 'anda', 'sebuah',
            'suatu', 'tersebut', 'oleh'
        ];

        return array_values(array_filter($words, function ($word) use ($stopWords) {
            return $word !== ''
                && !in_array($word, $stopWords)
                && mb_strlen($word, 'UTF-8') > 1;
        }));
    }

    // ========================================
    // MEMBUAT VEKTOR TF-IDF
    // ========================================

    private function buildTfIdfVector($tokens, $idf)
    {
        $wordCounts = array_count_values($tokens);

        $vector = [];

        foreach ($wordCounts as $word => $count) {
            $vector[$word] = $count * ($idf[$word] ?? 0);
        }

        return $vector;
    }

    // ========================================
    // COSINE SIMILARITY
    // ========================================

    private function cosineSimilarity($vectorA, $vectorB)
    {
        if (empty($vectorA) || empty($vectorB)) {
            return 0;
        }

        $dotProduct = 0;

        foreach ($vectorA as $word => $value) {
            if (isset($vectorB[$word])) {
                $dotProduct += $value * $vectorB[$word];
            }
        }

        $magnitudeA = sqrt(
            array_sum(array_map(
                fn($value) => $value * $value,
                $vectorA
            ))
        );

        $magnitudeB = sqrt(
            array_sum(array_map(
                fn($value) => $value * $value,
                $vectorB
            ))
        );

        if ($magnitudeA == 0 || $magnitudeB == 0) {
            return 0;
        }

        return $dotProduct / ($magnitudeA * $magnitudeB);
    }

    // Menolak pertanyaan dan jawaban
    public function reject(Request $request, Pertanyaan $pertanyaan)
    {
        $this->checkValidator();

        $request->validate([
            'catatan_review' => 'required|string|max:1000',
        ], [
            'catatan_review.required' => 'Alasan penolakan wajib diisi.',
            'catatan_review.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        if ($pertanyaan->status !== 'pending') {
            return back()->with('error', 'Pertanyaan ini sudah diperiksa.');
        }

        $pertanyaan->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'catatan_review' => $request->catatan_review,
        ]);

        return back()->with('success', 'Pertanyaan berhasil ditolak. Catatan penolakan telah disimpan.');
    }
}
