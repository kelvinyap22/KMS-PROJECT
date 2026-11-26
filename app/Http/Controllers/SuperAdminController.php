<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Pertanyaan;
use App\Models\PertanyaanView;
use App\Models\Kategori;
use App\Models\User;
use App\Models\Role;
use App\Models\SaranPertanyaan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SuperAdminController extends Controller
{
    private function checkSuperAdmin()
    {
        abort_unless(
            auth()->check() && auth()->user()->role_id == 3,
            403,
            'Anda tidak memiliki akses ke halaman Super Admin.'
        );
    }

    public function index(Request $request)
    {
        $this->checkSuperAdmin();

        // Query Pertanyaan: KECUALIKAN status 'draft' & eager load relasi
        $queryPertanyaan = Pertanyaan::with(['kategori', 'creator', 'reviewer'])
            ->where('status', '!=', 'draft');

        if ($request->filled('search')) {
            $queryPertanyaan->where('pertanyaan', 'like', '%' . $request->search . '%');
        }

        if ($request->filled('kategori')) {
            $queryPertanyaan->where('kategori_id', $request->kategori);
        }

        if ($request->filled('status') && $request->status !== 'draft') {
            $queryPertanyaan->where('status', $request->status);
        }

        $pertanyaans = $queryPertanyaan->latest()->paginate(10, ['*'], 'faq_page')->withQueryString();

        // Data statistik (tanpa draft)
        $totalPertanyaan = Pertanyaan::where('status', '!=', 'draft')->count();
        $totalPending    = Pertanyaan::where('status', 'pending')->count();
        $totalPublished  = Pertanyaan::where('status', 'published')->count();
        $totalUser       = User::count();

        // Data pendukung
        $kategoris        = Kategori::withCount('pertanyaans')->get();
        $users            = User::with('role')->latest()->paginate(10, ['*'], 'user_page');
        $roles            = Role::all();
        $saranPertanyaans = SaranPertanyaan::with(['mahasiswa', 'petugas'])->latest()->paginate(10, ['*'], 'saran_page');

        // ========================================
        // PERFORMA PERTANYAAN (TRENDING & VIEWS)
        // ========================================
        $bulanIni = now()->format('Y-m');

        $availablePeriods = PertanyaanView::select('periode_bulan')
            ->distinct()
            ->orderByDesc('periode_bulan')
            ->pluck('periode_bulan');

        if (!$availablePeriods->contains($bulanIni)) {
            $availablePeriods = collect([$bulanIni])->concat($availablePeriods)->values();
        }

        $requestedPeriode = (string) $request->input('periode', $bulanIni);
        if ($requestedPeriode === 'all') {
            $selectedPeriode = 'all';
        } elseif (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $requestedPeriode)) {
            $selectedPeriode = $requestedPeriode;
        } else {
            $selectedPeriode = $bulanIni;
        }

        $selectedKategoriPerforma = $request->filled('kategori_performa')
            ? $request->input('kategori_performa')
            : null;

        $viewPeriodFilter = function ($query) use ($selectedPeriode) {
            if ($selectedPeriode !== 'all') {
                $query->where('periode_bulan', $selectedPeriode);
            }
        };

        $viewsMetricsQuery = PertanyaanView::query()
            ->join('pertanyaans', 'pertanyaan_views.pertanyaan_id', '=', 'pertanyaans.id')
            ->where('pertanyaans.status', 'published')
            ->when($selectedKategoriPerforma, function ($q) use ($selectedKategoriPerforma) {
                $q->where('pertanyaans.kategori_id', $selectedKategoriPerforma);
            })
            ->when($selectedPeriode !== 'all', function ($q) use ($selectedPeriode) {
                $q->where('pertanyaan_views.periode_bulan', $selectedPeriode);
            });

        $performaTotalViews = (clone $viewsMetricsQuery)->count();
        $performaUniqueMahasiswa = (clone $viewsMetricsQuery)->distinct('pertanyaan_views.mahasiswa_id')->count('pertanyaan_views.mahasiswa_id');

        $performaPublishedCount = Pertanyaan::where('status', 'published')
            ->when($selectedKategoriPerforma, fn ($q) => $q->where('kategori_id', $selectedKategoriPerforma))
            ->count();

        $performaZeroViewsCount = Pertanyaan::where('status', 'published')
            ->when($selectedKategoriPerforma, fn ($q) => $q->where('kategori_id', $selectedKategoriPerforma))
            ->whereDoesntHave('views', $viewPeriodFilter)
            ->count();

        $performaBaseQuery = Pertanyaan::with(['kategori', 'creator', 'reviewer'])
            ->where('status', 'published')
            ->when($selectedKategoriPerforma, function ($q) use ($selectedKategoriPerforma) {
                $q->where('kategori_id', $selectedKategoriPerforma);
            })
            ->withCount([
                'views as period_views_count' => $viewPeriodFilter,
                'views as total_views_count',
            ]);

        $topPerformaQuestion = (clone $performaBaseQuery)
            ->orderByDesc('period_views_count')
            ->orderByDesc('total_views_count')
            ->orderByDesc('id')
            ->first();

        $topTrendingIds = Pertanyaan::where('status', 'published')
            ->whereHas('views', $viewPeriodFilter)
            ->withCount(['views as period_views_count' => $viewPeriodFilter])
            ->orderByDesc('period_views_count')
            ->orderByDesc('id')
            ->limit(5)
            ->pluck('id')
            ->all();

        $performaPertanyaans = (clone $performaBaseQuery)
            ->orderByDesc('period_views_count')
            ->orderByDesc('total_views_count')
            ->latest()
            ->paginate(10, ['*'], 'performa_page')
            ->withQueryString();

        $maxPeriodViews = max(1, (int) ($topPerformaQuestion->period_views_count ?? 0));

        // Data grafik Top Pertanyaan (maksimal 5 dengan view > 0)
        $chartTopQuestions = (clone $performaBaseQuery)
            ->whereHas('views', $viewPeriodFilter)
            ->orderByDesc('period_views_count')
            ->orderByDesc('id')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                $label = mb_strlen($item->pertanyaan) > 42
                    ? mb_substr($item->pertanyaan, 0, 42) . '...'
                    : $item->pertanyaan;

                return [
                    'label' => $label,
                    'full_question' => $item->pertanyaan,
                    'kategori' => $item->kategori->nama ?? 'Umum',
                    'views' => (int) $item->period_views_count,
                ];
            })
            ->values();

        // Data grafik tren bulanan
        $monthlyTrendRaw = PertanyaanView::query()
            ->join('pertanyaans', 'pertanyaan_views.pertanyaan_id', '=', 'pertanyaans.id')
            ->where('pertanyaans.status', 'published')
            ->when($selectedKategoriPerforma, function ($q) use ($selectedKategoriPerforma) {
                $q->where('pertanyaans.kategori_id', $selectedKategoriPerforma);
            })
            ->select(
                'pertanyaan_views.periode_bulan',
                DB::raw('COUNT(*) as total_views'),
                DB::raw('COUNT(DISTINCT pertanyaan_views.mahasiswa_id) as unique_mahasiswa')
            )
            ->groupBy('pertanyaan_views.periode_bulan')
            ->orderBy('pertanyaan_views.periode_bulan')
            ->get();

        $chartMonthlyTrend = $monthlyTrendRaw->map(function ($row) {
            try {
                $formattedLabel = Carbon::createFromFormat('Y-m', $row->periode_bulan)->format('M Y');
            } catch (\Throwable) {
                $formattedLabel = $row->periode_bulan;
            }

            return [
                'periode' => $row->periode_bulan,
                'label' => $formattedLabel,
                'views' => (int) $row->total_views,
                'unique_mahasiswa' => (int) $row->unique_mahasiswa,
            ];
        })->values();

        // Data grafik performa per kategori pada periode terpilih
        $categoryViewCounts = PertanyaanView::query()
            ->join('pertanyaans', 'pertanyaan_views.pertanyaan_id', '=', 'pertanyaans.id')
            ->where('pertanyaans.status', 'published')
            ->when($selectedPeriode !== 'all', function ($q) use ($selectedPeriode) {
                $q->where('pertanyaan_views.periode_bulan', $selectedPeriode);
            })
            ->select('pertanyaans.kategori_id', DB::raw('COUNT(*) as total_views'))
            ->groupBy('pertanyaans.kategori_id')
            ->pluck('total_views', 'pertanyaans.kategori_id');

        $publishedPerCategory = Pertanyaan::where('status', 'published')
            ->select('kategori_id', DB::raw('COUNT(*) as total_faq'))
            ->groupBy('kategori_id')
            ->pluck('total_faq', 'kategori_id');

        $chartCategoryViews = $kategoris->map(function ($kat) use ($categoryViewCounts, $publishedPerCategory) {
            return [
                'nama' => $kat->nama,
                'views' => (int) ($categoryViewCounts[$kat->id] ?? 0),
                'total_faq' => (int) ($publishedPerCategory[$kat->id] ?? 0),
            ];
        })->sortByDesc('views')->values();

        return view('SuperAdmin.index', compact(
            'pertanyaans',
            'kategoris',
            'users',
            'roles',
            'saranPertanyaans',
            'totalPertanyaan',
            'totalPending',
            'totalPublished',
            'totalUser',
            'availablePeriods',
            'selectedPeriode',
            'selectedKategoriPerforma',
            'performaTotalViews',
            'performaUniqueMahasiswa',
            'performaZeroViewsCount',
            'performaPublishedCount',
            'topPerformaQuestion',
            'topTrendingIds',
            'performaPertanyaans',
            'maxPeriodViews',
            'chartTopQuestions',
            'chartMonthlyTrend',
            'chartCategoryViews'
        ));
    }

    // CRUD USER
    public function storeUser(Request $request)
    {
        $this->checkSuperAdmin();
        $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role_id'  => 'required|exists:roles,id',
        ]);

        User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'role_id'  => $request->role_id,
        ]);

        return back()->with('success', 'User staff baru berhasil ditambahkan.');
    }

    public function updateUser(Request $request, $id)
    {
        $this->checkSuperAdmin();
        $user = User::findOrFail($id);

        $request->validate([
            'name'    => 'required|string|max:255',
            'email'   => 'required|email|unique:users,email,' . $id,
            'role_id' => 'required|exists:roles,id',
        ]);

        $data = [
            'name'    => $request->name,
            'email'   => $request->email,
            'role_id' => $request->role_id,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);
        return back()->with('success', 'Data user berhasil diperbarui.');
    }

    public function destroyUser($id)
    {
        $this->checkSuperAdmin();
        if (auth()->id() == $id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        User::findOrFail($id)->delete();
        return back()->with('success', 'User berhasil dihapus.');
    }

    // CRUD KATEGORI
    public function storeKategori(Request $request)
    {
        $this->checkSuperAdmin();
        $request->validate([
            'nama'      => 'required|string|max:100|unique:kategoris,nama',
            'deskripsi' => 'nullable|string|max:1000',
        ]);

        Kategori::create([
            'nama'      => $request->nama,
            'deskripsi' => $request->deskripsi,
        ]);

        return back()->with('success', 'Kategori baru berhasil ditambahkan.');
    }

    public function updateKategori(Request $request, $id)
    {
        $this->checkSuperAdmin();
        $kategori = Kategori::findOrFail($id);

        $request->validate([
            'nama'      => 'required|string|max:100|unique:kategoris,nama,' . $id,
            'deskripsi' => 'nullable|string|max:1000',
        ]);

        $kategori->update([
            'nama'      => $request->nama,
            'deskripsi' => $request->deskripsi,
        ]);

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroyKategori($id)
    {
        $this->checkSuperAdmin();
        Kategori::findOrFail($id)->delete();
        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    // EDIT PERTANYAAN FAQ (KHUSUS STATUS PUBLISHED)
    public function updatePertanyaan(Request $request, $id)
    {
        $this->checkSuperAdmin();
        $pertanyaan = Pertanyaan::findOrFail($id);

        if ($pertanyaan->status !== 'published') {
            return back()->with('error', 'Super Admin hanya dapat mengedit pertanyaan yang sudah berstatus Published.');
        }

        $request->validate([
            'kategori_id' => 'required|exists:kategoris,id',
            'pertanyaan'  => 'required|string',
            'jawaban'     => 'required|string',
        ]);

        $pertanyaan->update([
            'kategori_id' => $request->kategori_id,
            'pertanyaan'  => $request->pertanyaan,
            'jawaban'     => $request->jawaban,
        ]);

        return back()->with('success', 'Pertanyaan FAQ berhasil diperbarui.');
    }

    // HAPUS PERTANYAAN FAQ (KHUSUS STATUS PUBLISHED)
    public function destroyPertanyaan($id)
    {
        $this->checkSuperAdmin();
        $pertanyaan = Pertanyaan::findOrFail($id);

        if ($pertanyaan->status !== 'published') {
            return back()->with('error', 'Super Admin hanya dapat menghapus pertanyaan yang sudah berstatus Published.');
        }

        $pertanyaan->delete();
        return back()->with('success', 'Pertanyaan FAQ berhasil dihapus.');
    }
}