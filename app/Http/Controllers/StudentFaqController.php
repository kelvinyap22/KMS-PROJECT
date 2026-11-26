<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Mahasiswa;
use App\Models\Pertanyaan;
use App\Models\Kategori;
use App\Models\SaranPertanyaan;
use Illuminate\Support\Facades\DB;

class StudentFaqController extends Controller
{
    // Menampilkan halaman utama FAQ mahasiswa
    public function index()
    {
        $kategoris = Kategori::orderBy('nama')->get();
        $bulanIni = now()->format('Y-m');

        $faqs = Pertanyaan::with('kategori')
            ->withCount(['views' => function ($query) use ($bulanIni) {
                 $query->where('periode_bulan', $bulanIni);
                 }])
            ->where('status', 'published')
            ->get()
            ->map(function ($item) {

                return [
                    'id' => $item->id,
                    'category' => $item->kategori->nama ?? 'Umum',
                    'question' => $item->pertanyaan,
                    'answer' => $item->jawaban,
                    'jumlah_dilihat' => $item->views_count,
                ];

            });

        return view('kms.index', compact('faqs', 'kategoris'));
    }

    public function incrementView($id)
    {
        $mahasiswaId = session('mahasiswa_id');

        if (!$mahasiswaId) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan login terlebih dahulu.'
            ], 401);
        }

        $pertanyaan = Pertanyaan::where('status', 'published')
            ->findOrFail($id);

        $bulanIni = now()->format('Y-m');
        
        // insertOrIgnore mencegah mahasiswa yang sama
        // dihitung berkali-kali untuk pertanyaan yang sama.
        DB::table('pertanyaan_views')->insertOrIgnore([
            'pertanyaan_id' => $pertanyaan->id,
            'mahasiswa_id' => $mahasiswaId,
            'periode_bulan' => $bulanIni,
        ]);

        $jumlahDilihat = DB::table('pertanyaan_views')
            ->where('pertanyaan_id', $pertanyaan->id)
            ->where('periode_bulan', $bulanIni)
            ->count();

        return response()->json([
            'success' => true,
            'jumlah_dilihat' => $jumlahDilihat,
        ]);
    }


    // Menyimpan saran pertanyaan mahasiswa
    public function storeSuggestion(Request $request)
    {
        // Pastikan mahasiswa sudah login
        $mahasiswaId = session('mahasiswa_id');

        if (!$mahasiswaId) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan login terlebih dahulu.'
            ], 401);
        }

        // Validasi pertanyaan
        $validated = $request->validate([
            'pertanyaan' => 'required|string|min:5|max:1000',
        ]);

        // Pastikan data mahasiswa masih tersedia
        $mahasiswa = Mahasiswa::find($mahasiswaId);

        if (!$mahasiswa) {
            $request->session()->forget(['mahasiswa_id', 'nrp']);

            return response()->json([
                'success' => false,
                'message' => 'Data mahasiswa tidak ditemukan. Silakan login kembali.'
            ], 404);
        }

        // Simpan saran pertanyaan
        SaranPertanyaan::create([
            'mahasiswa_id' => $mahasiswa->id,
            'pertanyaan' => $validated['pertanyaan'],
            'ditangani_oleh' => null,
            'status' => 'baru',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Saran pertanyaan berhasil dikirim ke Tim Data Entry!'
        ]);
    }
}
