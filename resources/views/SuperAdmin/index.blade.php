<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Super Admin - KMS UBAYA</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>

<body class="bg-gray-100 text-gray-800 min-h-screen">

    <!-- HEADER -->
    <header class="bg-white border-b shadow-sm sticky top-0 z-30">
        <div class="max-w-7xl mx-auto px-6 py-4 flex justify-between items-center">
            <div>
                <h1 class="text-2xl font-bold text-blue-700 flex items-center">
                    <i class="fa-solid fa-book-open mr-2"></i> Knowledge Management System
                </h1>
                <p class="text-xs text-gray-500">Dashboard Super Admin</p>
            </div>

            <div class="flex items-center gap-4">
                <div class="text-right hidden sm:block">
                    <p class="font-semibold text-sm">{{ auth()->user()->name ?? 'Super Admin' }}</p>
                    <p class="text-xs text-gray-500">Super Admin</p>
                </div>

                <form action="{{ route('staff.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg text-sm font-medium flex items-center transition shadow-sm">
                        <i class="fa-solid fa-right-from-bracket mr-2"></i> Logout
                    </button>
                </form>
            </div>
        </div>
    </header>

    <!-- CONTENT CONTAINER -->
    <main class="max-w-7xl mx-auto px-6 py-8">

        <!-- ALERTS -->
        @if(session('success'))
            <div class="mb-5 p-4 bg-green-100 border border-green-200 text-green-700 rounded-xl text-sm flex items-center shadow-sm">
                <i class="fa-solid fa-circle-check mr-2 text-base"></i> {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-5 p-4 bg-red-100 border border-red-200 text-red-700 rounded-xl text-sm flex items-center shadow-sm">
                <i class="fa-solid fa-circle-exclamation mr-2 text-base"></i> {{ session('error') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-5 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
                <ul class="list-disc ml-5 space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- TITLE & ACTION BUTTONS -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-2xl font-bold text-gray-900">Dashboard Super Admin</h2>
                <p class="text-gray-500 text-sm">Kelola pengguna, kategori, publikasi FAQ, dan monitoring saran pertanyaan mahasiswa.</p>
            </div>

            <div class="flex flex-wrap gap-3">
                <button onclick="openModalUser()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-lg text-sm font-medium shadow flex items-center transition">
                    <i class="fa-solid fa-user-plus mr-2"></i> Tambah User
                </button>
                <button onclick="openModalKategori()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2.5 rounded-lg text-sm font-medium shadow flex items-center transition">
                    <i class="fa-solid fa-folder-plus mr-2"></i> Tambah Kategori
                </button>
            </div>
        </div>

        <!-- STATISTIK CARDS -->
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-5 mb-8">
            <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-blue-500 flex justify-between items-center">
                <div>
                    <p class="text-gray-500 text-xs font-semibold uppercase tracking-wider">TOTAL PUBLIK/VALIDASI</p>
                    <h3 class="text-3xl font-bold text-gray-900 mt-1">{{ $totalPertanyaan }}</h3>
                </div>
                <i class="fa-solid fa-database text-3xl text-blue-500"></i>
            </div>

            <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-yellow-500 flex justify-between items-center">
                <div>
                    <p class="text-gray-500 text-xs font-semibold uppercase tracking-wider">MENUNGGU VALIDASI</p>
                    <h3 class="text-3xl font-bold text-gray-900 mt-1">{{ $totalPending }}</h3>
                </div>
                <i class="fa-solid fa-clock text-3xl text-yellow-500"></i>
            </div>

            <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-green-500 flex justify-between items-center">
                <div>
                    <p class="text-gray-500 text-xs font-semibold uppercase tracking-wider">APPROVED / PUBLISHED</p>
                    <h3 class="text-3xl font-bold text-gray-900 mt-1">{{ $totalPublished }}</h3>
                </div>
                <i class="fa-solid fa-circle-check text-3xl text-green-500"></i>
            </div>

            <div class="bg-white p-5 rounded-xl shadow-sm border-l-4 border-purple-500 flex justify-between items-center">
                <div>
                    <p class="text-gray-500 text-xs font-semibold uppercase tracking-wider">TOTAL USER STAFF</p>
                    <h3 class="text-3xl font-bold text-gray-900 mt-1">{{ $totalUser }}</h3>
                </div>
                <i class="fa-solid fa-users text-3xl text-purple-500"></i>
            </div>
        </div>

        <!-- TAB NAVIGASI -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-2 mb-6 flex flex-wrap gap-2">
            <button onclick="switchTab('faq')" id="tab-faq" class="tab-btn px-5 py-2.5 rounded-lg text-sm font-semibold transition text-gray-600 hover:bg-gray-100">
                <i class="fa-solid fa-list mr-2"></i> Master FAQ
            </button>
            <button onclick="switchTab('performa')" id="tab-performa" class="tab-btn px-5 py-2.5 rounded-lg text-sm font-semibold transition text-gray-600 hover:bg-gray-100">
                <i class="fa-solid fa-chart-line mr-2"></i> Performa Pertanyaan
            </button>
            <button onclick="switchTab('users')" id="tab-users" class="tab-btn px-5 py-2.5 rounded-lg text-sm font-semibold transition text-gray-600 hover:bg-gray-100">
                <i class="fa-solid fa-users-gear mr-2"></i> Manajemen User & Role
            </button>
            <button onclick="switchTab('kategori')" id="tab-kategori" class="tab-btn px-5 py-2.5 rounded-lg text-sm font-semibold transition text-gray-600 hover:bg-gray-100">
                <i class="fa-solid fa-folder-tree mr-2"></i> Kelola Kategori
            </button>
            <button onclick="switchTab('saran')" id="tab-saran" class="tab-btn px-5 py-2.5 rounded-lg text-sm font-semibold transition text-gray-600 hover:bg-gray-100">
                <i class="fa-solid fa-comments mr-2"></i> Saran Mahasiswa
            </button>
        </div>

        <!-- TAB 1: MASTER FAQ -->
        <div id="content-faq" class="tab-content hidden">
            <div class="bg-white p-5 rounded-xl shadow-sm mb-6 border border-gray-100">
                <form action="{{ route('superadmin.dashboard') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Cari Pertanyaan</label>
                        <input type="text" name="search" value="{{ request('search') }}" placeholder="Masukkan pertanyaan..." class="w-full border rounded-lg px-4 py-2 text-sm focus:ring-2 focus:ring-blue-500 outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
                        <select name="kategori" class="w-full border rounded-lg px-4 py-2 text-sm">
                            <option value="">Semua Kategori</option>
                            @foreach($kategoris as $kategori)
                                <option value="{{ $kategori->id }}" {{ request('kategori') == $kategori->id ? 'selected' : '' }}>
                                    {{ $kategori->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                        <select name="status" class="w-full border rounded-lg px-4 py-2 text-sm">
                            <option value="">Semua Status Validasi</option>
                            <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>Pending</option>
                            <option value="published" {{ request('status') == 'published' ? 'selected' : '' }}>Published</option>
                            <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium flex-1 shadow-sm">
                            <i class="fa-solid fa-filter mr-1"></i> Filter
                        </button>
                        <a href="{{ route('superadmin.dashboard') }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- TABLE FAQ -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b flex justify-between items-center bg-gray-50">
                    <h3 class="font-bold text-gray-900 flex items-center">
                        <i class="fa-solid fa-list mr-2 text-blue-600"></i> Master Pertanyaan FAQ (Siap / Dalam Validasi)
                    </h3>
                    <span class="text-xs font-semibold px-3 py-1 bg-blue-100 text-blue-700 rounded-full">
                        {{ $pertanyaans->total() }} Data Terfilter
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-600 border-b">
                            <tr>
                                <th class="px-5 py-4">No</th>
                                <th class="px-5 py-4">Kategori</th>
                                <th class="px-5 py-4">Pertanyaan & Jawaban</th>
                                <th class="px-5 py-4 text-center">Status</th>
                                <th class="px-5 py-4 text-center">Pembuat & Validator</th>
                                <th class="px-5 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($pertanyaans as $index => $item)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-4 text-gray-500">{{ $pertanyaans->firstItem() + $index }}</td>
                                    <td class="px-5 py-4">
                                        <span class="px-2.5 py-1 bg-gray-100 text-gray-700 rounded-lg text-xs font-semibold">
                                            {{ $item->kategori->nama ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 max-w-md">
                                        <p class="font-semibold text-gray-900 mb-1">{{ $item->pertanyaan }}</p>
                                        <p class="text-gray-600 text-xs leading-relaxed line-clamp-2">{{ $item->jawaban }}</p>

                                        @if($item->catatan_review)
                                            <div class="mt-2 text-xs bg-red-50 text-red-700 border border-red-100 p-2 rounded-lg flex items-start gap-1">
                                                <i class="fa-solid fa-comment-dots mt-0.5"></i>
                                                <span><strong>Catatan Validator:</strong> {{ $item->catatan_review }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        @php
                                            $badge = match($item->status) {
                                                'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                                'published' => 'bg-green-100 text-green-800 border-green-200',
                                                'rejected' => 'bg-red-100 text-red-800 border-red-200',
                                                default => 'bg-gray-100 text-gray-700'
                                            };
                                        @endphp
                                        <span class="px-3 py-1 border rounded-full text-xs font-semibold {{ $badge }}">
                                            {{ ucfirst($item->status) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-center text-xs text-gray-600 space-y-1">
                                        <div>
                                            <span class="text-gray-400">Pembuat:</span>
                                            <p class="font-medium text-gray-900">
                                                <i class="fa-solid fa-user-pen mr-1 text-blue-500"></i>
                                                {{ $item->creator->name ?? '-' }}
                                            </p>
                                        </div>
                                        <div>
                                            <span class="text-gray-400">Validator:</span>
                                            <p class="font-medium {{ $item->reviewer ? 'text-green-700' : 'text-gray-400' }}">
                                                <i class="fa-solid fa-user-check mr-1"></i>
                                                {{ $item->reviewer->name ?? 'Belum Diverifikasi' }}
                                            </p>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <div class="flex justify-center items-center gap-1.5">
                                            <!-- DETAIL (Tampil untuk semua status: pending, published, rejected) -->
                                            <button onclick="openModalDetailFaq({{ json_encode($item->load(['kategori', 'creator', 'reviewer'])) }})" class="bg-blue-100 hover:bg-blue-200 text-blue-700 p-2 rounded-lg text-xs" title="Lihat Detail & Audit">
                                                <i class="fa-solid fa-eye"></i>
                                            </button>

                                            <!-- EDIT & HAPUS (Hanya muncul jika status sudah Published) -->
                                            @if($item->status === 'published')
                                                <!-- EDIT -->
                                                <button onclick="openModalEditFaq({{ json_encode($item) }})" class="bg-yellow-100 hover:bg-yellow-200 text-yellow-700 p-2 rounded-lg text-xs" title="Edit FAQ">
                                                    <i class="fa-solid fa-pen"></i>
                                                </button>

                                                <!-- HAPUS -->
                                                <form action="{{ route('superadmin.pertanyaan.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pertanyaan ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="bg-red-100 hover:bg-red-200 text-red-700 p-2 rounded-lg text-xs" title="Hapus FAQ">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-10 text-gray-400">
                                        <i class="fa-solid fa-folder-open text-3xl mb-2"></i>
                                        <p>Tidak ada data pertanyaan (Draft disembunyikan dari Super Admin).</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t">
                    {{ $pertanyaans->links() }}
                </div>
            </div>
        </div>

        <!-- TAB 2: MANAJEMEN USER -->
        <div id="content-users" class="tab-content hidden">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b flex justify-between items-center bg-gray-50">
                    <h3 class="font-bold text-gray-900 flex items-center">
                        <i class="fa-solid fa-users-gear mr-2 text-blue-600"></i> Daftar User & Role Staff
                    </h3>
                    <button onclick="openModalUser()" class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold">
                        + User Baru
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-600 border-b">
                            <tr>
                                <th class="px-5 py-4">ID</th>
                                <th class="px-5 py-4">Nama Lengkap</th>
                                <th class="px-5 py-4">Email</th>
                                <th class="px-5 py-4 text-center">Role</th>
                                <th class="px-5 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($users as $user)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-4 text-gray-500">#{{ $user->id }}</td>
                                    <td class="px-5 py-4 font-semibold text-gray-900">{{ $user->name }}</td>
                                    <td class="px-5 py-4 text-gray-600">{{ $user->email }}</td>
                                    <td class="px-5 py-4 text-center">
                                        @php
                                            $roleBadge = match($user->role_id) {
                                                1 => 'bg-blue-100 text-blue-800 border-blue-200',
                                                2 => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                                3 => 'bg-purple-100 text-purple-800 border-purple-200',
                                                default => 'bg-gray-100 text-gray-700'
                                            };
                                        @endphp
                                        <span class="px-3 py-1 border rounded-full text-xs font-semibold {{ $roleBadge }}">
                                            {{ $user->role->nama ?? 'Tanpa Role' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <div class="flex justify-center items-center gap-2">
                                            <button onclick="openModalEditUser({{ json_encode($user) }})" class="bg-yellow-100 hover:bg-yellow-200 text-yellow-700 p-2 rounded-lg text-xs" title="Edit User">
                                                <i class="fa-solid fa-user-pen"></i>
                                            </button>
                                            @if($user->id !== auth()->id())
                                                <form action="{{ route('superadmin.users.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Yakin ingin menghapus user ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="bg-red-100 hover:bg-red-200 text-red-700 p-2 rounded-lg text-xs" title="Hapus User">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4 border-t">{{ $users->links() }}</div>
            </div>
        </div>

        <!-- TAB 3: KELOLA KATEGORI -->
        <div id="content-kategori" class="tab-content hidden">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b flex justify-between items-center bg-gray-50">
                    <h3 class="font-bold text-gray-900 flex items-center">
                        <i class="fa-solid fa-folder-tree mr-2 text-indigo-600"></i> Daftar Kategori Knowledge Base
                    </h3>
                    <button onclick="openModalKategori()" class="bg-indigo-600 hover:bg-indigo-700 text-white px-3 py-1.5 rounded-lg text-xs font-semibold">
                        + Kategori Baru
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-600 border-b">
                            <tr>
                                <th class="px-5 py-4">ID</th>
                                <th class="px-5 py-4">Nama Kategori</th>
                                <th class="px-5 py-4">Deskripsi</th>
                                <th class="px-5 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($kategoris as $kat)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-4 text-gray-500">#{{ $kat->id }}</td>
                                    <td class="px-5 py-4 font-bold text-gray-900">{{ $kat->nama }}</td>
                                    <td class="px-5 py-4 text-gray-600 text-xs">{{ $kat->deskripsi }}</td>
                                    <td class="px-5 py-4 text-center">
                                        <div class="flex justify-center items-center gap-2">
                                            <button onclick="openModalEditKategori({{ json_encode($kat) }})" class="bg-yellow-100 hover:bg-yellow-200 text-yellow-700 p-2 rounded-lg text-xs" title="Edit Kategori">
                                                <i class="fa-solid fa-pen"></i>
                                            </button>
                                            <form action="{{ route('superadmin.kategori.destroy', $kat->id) }}" method="POST" onsubmit="return confirm('Yakin menghapus kategori ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="bg-red-100 hover:bg-red-200 text-red-700 p-2 rounded-lg text-xs" title="Hapus Kategori">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- TAB 4: SARAN MAHASISWA (MONITORING ONLY) -->
        <div id="content-saran" class="tab-content hidden">
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b flex justify-between items-center bg-gray-50">
                    <h3 class="font-bold text-gray-900 flex items-center">
                        <i class="fa-solid fa-comments mr-2 text-green-600"></i> Monitoring Saran Pertanyaan Mahasiswa
                    </h3>
                    <span class="text-xs font-semibold px-3 py-1 bg-green-100 text-green-700 rounded-full">
                        {{ $saranPertanyaans->total() }} Total Saran
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-600 border-b">
                            <tr>
                                <th class="px-5 py-4">NRP Mahasiswa</th>
                                <th class="px-5 py-4">Isi Pertanyaan/Saran</th>
                                <th class="px-5 py-4 text-center">Status</th>
                                <th class="px-5 py-4 text-center">Ditangani Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($saranPertanyaans as $saran)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-4 font-semibold text-blue-700">{{ $saran->mahasiswa->nrp ?? 'Mahasiswa' }}</td>
                                    <td class="px-5 py-4 text-gray-800 leading-relaxed max-w-md">{{ $saran->pertanyaan }}</td>
                                    <td class="px-5 py-4 text-center">
                                        @php
                                            $saranBadge = match($saran->status) {
                                                'baru' => 'bg-blue-100 text-blue-800 border-blue-200',
                                                'diproses' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                                'selesai' => 'bg-green-100 text-green-800 border-green-200',
                                                'ditolak' => 'bg-red-100 text-red-800 border-red-200',
                                                default => 'bg-gray-100 text-gray-700 border-gray-200'
                                            };
                                        @endphp
                                        <span class="px-3 py-1 border rounded-full text-xs font-semibold {{ $saranBadge }}">
                                            {{ ucfirst($saran->status) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 text-center text-xs text-gray-600">
                                        {{ $saran->petugas->name ?? 'Belum Diproses' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-8 text-gray-400">Belum ada saran dari mahasiswa.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t">
                    {{ $saranPertanyaans->links() }}
                </div>
            </div>
        </div>

        <!-- TAB 5: PERFORMA PERTANYAAN -->
        <div id="content-performa" class="tab-content hidden space-y-6">
            @php
                $selectedPeriodeLabel = $selectedPeriode === 'all'
                    ? 'Semua Periode'
                    : \Carbon\Carbon::createFromFormat('Y-m', $selectedPeriode)->format('M Y');
            @endphp

            <!-- FILTER PERFORMA -->
            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                <form action="{{ route('superadmin.dashboard') }}" method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Periode Bulan</label>
                        <select name="periode" class="w-full border rounded-lg px-4 py-2 text-sm">
                            <option value="all" {{ $selectedPeriode === 'all' ? 'selected' : '' }}>
                                Semua Periode (All-Time)
                            </option>
                            @foreach($availablePeriods as $period)
                                @php
                                    try {
                                        $periodLabel = \Carbon\Carbon::createFromFormat('Y-m', $period)->format('F Y');
                                    } catch (\Throwable) {
                                        $periodLabel = $period;
                                    }
                                @endphp
                                <option value="{{ $period }}" {{ $selectedPeriode === $period ? 'selected' : '' }}>
                                    {{ $periodLabel }} ({{ $period }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Filter Kategori</label>
                        <select name="kategori_performa" class="w-full border rounded-lg px-4 py-2 text-sm">
                            <option value="">Semua Kategori</option>
                            @foreach($kategoris as $kategori)
                                <option value="{{ $kategori->id }}" {{ (string) $selectedKategoriPerforma === (string) $kategori->id ? 'selected' : '' }}>
                                    {{ $kategori->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-2 flex flex-wrap items-center gap-2">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded-lg text-sm font-medium shadow-sm transition">
                            <i class="fa-solid fa-filter mr-1"></i> Terapkan Filter
                        </button>
                        <a href="{{ route('superadmin.dashboard', ['periode' => now()->format('Y-m')]) }}" class="bg-gray-200 hover:bg-gray-300 text-gray-700 px-4 py-2 rounded-lg text-sm font-medium transition">
                            Bulan Ini
                        </a>
                        <span class="ml-auto text-xs text-gray-500">
                            Menampilkan performa periode: <strong class="text-gray-800">{{ $selectedPeriodeLabel }}</strong>
                        </span>
                    </div>
                </form>
            </div>

            <!-- KPI PERFORMA PERTANYAAN -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Total Pembacaan (Views)</p>
                        <h3 class="text-3xl font-bold text-gray-900 mt-2">{{ number_format($performaTotalViews) }}</h3>
                        <p class="text-xs text-gray-400 mt-1">Periode: {{ $selectedPeriodeLabel }}</p>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-orange-50 text-orange-600 flex items-center justify-center">
                        <i class="fa-solid fa-fire text-lg"></i>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">Mahasiswa Unik</p>
                        <h3 class="text-3xl font-bold text-gray-900 mt-2">{{ number_format($performaUniqueMahasiswa) }}</h3>
                        <p class="text-xs text-gray-400 mt-1">Mahasiswa yang membuka FAQ</p>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                        <i class="fa-solid fa-user-graduate text-lg"></i>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 flex justify-between items-start gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">#1 Paling Trending</p>
                        @if($topPerformaQuestion && $topPerformaQuestion->period_views_count > 0)
                            <h3 class="text-xl font-bold text-amber-700 mt-2">{{ $topPerformaQuestion->period_views_count }} Views</h3>
                            <p class="text-xs text-gray-600 mt-1 line-clamp-2" title="{{ $topPerformaQuestion->pertanyaan }}">
                                {{ $topPerformaQuestion->pertanyaan }}
                            </p>
                        @else
                            <h3 class="text-xl font-bold text-gray-400 mt-2">0 Views</h3>
                            <p class="text-xs text-gray-400 mt-1">Belum ada kunjungan FAQ</p>
                        @endif
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-trophy text-lg"></i>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100 flex justify-between items-start">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500">FAQ Belum Dibuka</p>
                        <h3 class="text-3xl font-bold text-gray-900 mt-2">{{ number_format($performaZeroViewsCount) }}</h3>
                        <p class="text-xs text-gray-400 mt-1">Dari {{ $performaPublishedCount }} FAQ published</p>
                    </div>
                    <div class="w-11 h-11 rounded-xl bg-gray-100 text-gray-600 flex items-center justify-center">
                        <i class="fa-regular fa-eye-slash text-lg"></i>
                    </div>
                </div>
            </div>

            <!-- CHARTS GRID -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- TOP 5 TRENDING -->
                <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="font-bold text-gray-900 text-base flex items-center gap-2">
                                <i class="fa-solid fa-ranking-star text-orange-500"></i>
                                Top 5 Pertanyaan Trending
                            </h3>
                            <p class="text-xs text-gray-500">Berdasarkan jumlah mahasiswa unik yang membuka FAQ ({{ $selectedPeriodeLabel }})</p>
                        </div>
                    </div>

                    @if($chartTopQuestions->isNotEmpty())
                        <div class="h-64">
                            <canvas id="chartTopQuestions"></canvas>
                        </div>
                    @else
                        <div class="h-64 flex flex-col items-center justify-center text-gray-400 text-sm bg-gray-50 rounded-xl border border-dashed border-gray-200">
                            <i class="fa-solid fa-chart-bar text-3xl mb-2"></i>
                            <p>Belum ada data pembacaan pertanyaan pada periode ini.</p>
                        </div>
                    @endif
                </div>

                <!-- DISTRIBUSI PER KATEGORI -->
                <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="font-bold text-gray-900 text-base flex items-center gap-2">
                                <i class="fa-solid fa-layer-group text-indigo-500"></i>
                                Views per Kategori
                            </h3>
                            <p class="text-xs text-gray-500">Distribusi minat mahasiswa tiap kategori ({{ $selectedPeriodeLabel }})</p>
                        </div>
                    </div>

                    @if($chartCategoryViews->sum('views') > 0)
                        <div class="h-64">
                            <canvas id="chartCategoryViews"></canvas>
                        </div>
                    @else
                        <div class="h-64 flex flex-col items-center justify-center text-gray-400 text-sm bg-gray-50 rounded-xl border border-dashed border-gray-200">
                            <i class="fa-solid fa-chart-pie text-3xl mb-2"></i>
                            <p>Belum ada views per kategori pada periode ini.</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- TREN BULANAN -->
            <div class="bg-white p-5 rounded-xl shadow-sm border border-gray-100">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h3 class="font-bold text-gray-900 text-base flex items-center gap-2">
                            <i class="fa-solid fa-chart-line text-blue-600"></i>
                            Tren Kunjungan Pertanyaan Bulanan
                        </h3>
                        <p class="text-xs text-gray-500">Perkembangan total views & mahasiswa aktif dari bulan ke bulan</p>
                    </div>
                </div>

                @if($chartMonthlyTrend->isNotEmpty())
                    <div class="h-64">
                        <canvas id="chartMonthlyTrend"></canvas>
                    </div>
                @else
                    <div class="h-52 flex flex-col items-center justify-center text-gray-400 text-sm bg-gray-50 rounded-xl border border-dashed border-gray-200">
                        <i class="fa-solid fa-chart-area text-3xl mb-2"></i>
                        <p>Belum ada riwayat tren kunjungan bulanan.</p>
                    </div>
                @endif
            </div>

            <!-- TABEL PERINGKAT PERFORMA PERTANYAAN -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                <div class="p-5 border-b flex flex-wrap justify-between items-center gap-2 bg-gray-50">
                    <div>
                        <h3 class="font-bold text-gray-900 flex items-center">
                            <i class="fa-solid fa-table-list mr-2 text-blue-600"></i> Peringkat Performa Pertanyaan Published
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Diurutkan berdasarkan views tertinggi pada periode {{ $selectedPeriodeLabel }}.
                        </p>
                    </div>
                    <span class="text-xs font-semibold px-3 py-1 bg-blue-100 text-blue-700 rounded-full">
                        {{ $performaPertanyaans->total() }} FAQ Published
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-gray-50 text-gray-600 border-b">
                            <tr>
                                <th class="px-5 py-4 text-center">Peringkat</th>
                                <th class="px-5 py-4">Kategori</th>
                                <th class="px-5 py-4">Pertanyaan</th>
                                <th class="px-5 py-4 w-48">Views ({{ $selectedPeriodeLabel }})</th>
                                <th class="px-5 py-4 text-center">Total Views</th>
                                <th class="px-5 py-4 text-center">Status Trending</th>
                                <th class="px-5 py-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($performaPertanyaans as $index => $faq)
                                @php
                                    $rank = $performaPertanyaans->firstItem() + $index;
                                    $periodViews = (int) $faq->period_views_count;
                                    $totalViews = (int) $faq->total_views_count;
                                    $barPercent = $periodViews > 0 ? min(100, round(($periodViews / $maxPeriodViews) * 100)) : 0;
                                    $isTopTrending = in_array($faq->id, $topTrendingIds, true) && $periodViews > 0;
                                @endphp
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-4 text-center font-bold">
                                        @if($periodViews > 0 && $rank <= 3)
                                            @php
                                                $medalClass = match($rank) {
                                                    1 => 'bg-amber-100 text-amber-800 border-amber-300',
                                                    2 => 'bg-slate-100 text-slate-700 border-slate-300',
                                                    3 => 'bg-orange-100 text-orange-800 border-orange-300',
                                                };
                                            @endphp
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs border {{ $medalClass }}">
                                                <i class="fa-solid fa-trophy text-[10px]"></i>
                                                #{{ $rank }}
                                            </span>
                                        @else
                                            <span class="text-gray-500">#{{ $rank }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="px-2.5 py-1 bg-gray-100 text-gray-700 rounded-lg text-xs font-semibold whitespace-nowrap">
                                            {{ $faq->kategori->nama ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 max-w-md">
                                        <p class="font-semibold text-gray-900">{{ $faq->pertanyaan }}</p>
                                        <p class="text-xs text-gray-400 mt-1">ID: #{{ $faq->id }}</p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-between text-xs font-semibold mb-1">
                                            <span class="{{ $periodViews > 0 ? 'text-gray-900' : 'text-gray-400' }}">
                                                {{ number_format($periodViews) }} views
                                            </span>
                                            <span class="text-gray-400">{{ $barPercent }}%</span>
                                        </div>
                                        <div class="w-full h-2 bg-gray-100 rounded-full overflow-hidden">
                                            <div class="h-full rounded-full {{ $isTopTrending ? 'bg-orange-500' : 'bg-blue-500' }}" style="width: {{ $barPercent }}%"></div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-center font-semibold text-gray-700">
                                        {{ number_format($totalViews) }}
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        @if($isTopTrending)
                                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-700 border border-orange-200 whitespace-nowrap">
                                                <i class="fa-solid fa-fire text-[10px]"></i>
                                                Top 5 Trending
                                            </span>
                                        @elseif($periodViews > 0)
                                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700 border border-green-200 whitespace-nowrap">
                                                Aktif Dibaca
                                            </span>
                                        @else
                                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-gray-100 text-gray-500 border border-gray-200 whitespace-nowrap">
                                                Belum Dibuka
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <button type="button"
                                            onclick="openModalDetailFaq({{ json_encode($faq->load(['kategori', 'creator', 'reviewer'])) }})"
                                            class="bg-blue-100 hover:bg-blue-200 text-blue-700 p-2 rounded-lg text-xs"
                                            title="Lihat Detail FAQ">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center py-10 text-gray-400">
                                        <i class="fa-solid fa-chart-simple text-3xl mb-2"></i>
                                        <p>Belum ada pertanyaan berstatus Published.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t">
                    {{ $performaPertanyaans->links() }}
                </div>
            </div>
        </div>

    </main>

    <!-- MODAL USER -->
    <div id="modalUser" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl max-w-md w-full shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-5 border-b flex justify-between items-center bg-gray-50 flex-shrink-0">
                <h3 id="modalUserTitle" class="font-bold text-gray-900">Tambah User Staff</h3>
                <button onclick="closeModal('modalUser')" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            <form id="formUser" action="{{ route('superadmin.users.store') }}" method="POST" class="flex flex-col flex-1 overflow-hidden">
                @csrf
                <input type="hidden" name="_method" id="methodUser" value="POST">

                <div class="p-5 space-y-4 overflow-y-auto flex-1">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="name" id="userName" required class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" name="email" id="userEmail" required class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Role Staff</label>
                        <select name="role_id" id="userRoleId" required class="w-full border rounded-lg px-3 py-2 text-sm">
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Password <span id="pwdHint" class="text-xs text-gray-400 font-normal"></span></label>
                        <input type="password" name="password" id="userPassword" class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="p-4 bg-gray-50 border-t flex justify-end gap-2 flex-shrink-0">
                    <button type="button" onclick="closeModal('modalUser')" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-300">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700">Simpan User</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL KATEGORI -->
    <div id="modalKategori" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl max-w-md w-full shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-5 border-b flex justify-between items-center bg-gray-50 flex-shrink-0">
                <h3 id="modalKategoriTitle" class="font-bold text-gray-900">Tambah Kategori</h3>
                <button onclick="closeModal('modalKategori')" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            <form id="formKategori" action="{{ route('superadmin.kategori.store') }}" method="POST" class="flex flex-col flex-1 overflow-hidden">
                @csrf
                <input type="hidden" name="_method" id="methodKategori" value="POST">

                <div class="p-5 space-y-4 overflow-y-auto flex-1">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Nama Kategori</label>
                        <input type="text" name="nama" id="kategoriNama" required class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
                        <textarea name="deskripsi" id="kategoriDeskripsi" rows="3" class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                    </div>
                </div>

                <div class="p-4 bg-gray-50 border-t flex justify-end gap-2 flex-shrink-0">
                    <button type="button" onclick="closeModal('modalKategori')" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-300">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700">Simpan Kategori</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT FAQ (KHUSUS STATUS PUBLISHED) -->
    <div id="modalFaq" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl max-w-lg w-full shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-5 border-b flex justify-between items-center bg-gray-50 flex-shrink-0">
                <div class="flex items-center gap-2">
                    <h3 class="font-bold text-gray-900">Edit Pertanyaan FAQ</h3>
                    <span class="px-2.5 py-0.5 bg-green-100 text-green-800 border border-green-200 rounded-full text-xs font-semibold">Published</span>
                </div>
                <button type="button" onclick="closeModal('modalFaq')" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>

            <form id="formFaq" method="POST" class="flex flex-col flex-1 overflow-hidden">
                @csrf
                @method('PUT')

                <div class="p-5 space-y-4 overflow-y-auto flex-1">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
                        <select name="kategori_id" id="faqKategoriId" required class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-blue-500">
                            @foreach($kategoris as $kat)
                                <option value="{{ $kat->id }}">{{ $kat->nama }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Pertanyaan</label>
                        <textarea name="pertanyaan" id="faqPertanyaan" rows="2" required class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Jawaban</label>
                        <textarea name="jawaban" id="faqJawaban" rows="4" required class="w-full border rounded-lg px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                    </div>
                </div>

                <div class="p-4 bg-gray-50 border-t flex justify-end gap-2 flex-shrink-0">
                    <button type="button" onclick="closeModal('modalFaq')" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-medium rounded-lg hover:bg-gray-300">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700">Update FAQ</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL DETAIL & AUDIT FAQ -->
    <div id="modalDetailFaq" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-4">
        <div class="bg-white rounded-xl max-w-lg w-full shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <div class="p-5 border-b flex justify-between items-center bg-gray-50 flex-shrink-0">
                <h3 class="font-bold text-gray-900">Detail FAQ & Audit Trail</h3>
                <button type="button" onclick="closeModal('modalDetailFaq')" class="text-gray-400 hover:text-gray-600"><i class="fa-solid fa-xmark text-lg"></i></button>
            </div>
            <div class="p-5 space-y-4 text-sm overflow-y-auto flex-1">
                <div>
                    <p class="text-xs text-gray-400 uppercase font-semibold">Kategori</p>
                    <p id="detailFaqKategori" class="font-semibold text-gray-800"></p>
                </div>
                <div>
                    <p class="text-xs text-gray-400 uppercase font-semibold">Pertanyaan</p>
                    <p id="detailFaqPertanyaan" class="font-bold text-gray-900 text-base mt-1"></p>
                </div>
                <div>
                    <p class="text-xs text-gray-400 uppercase font-semibold">Jawaban</p>
                    <p id="detailFaqJawaban" class="bg-gray-50 border p-3 rounded-lg text-gray-700 mt-1 leading-relaxed whitespace-pre-line"></p>
                </div>
                <div class="grid grid-cols-2 gap-4 pt-2 border-t">
                    <div>
                        <p class="text-xs text-gray-400 uppercase font-semibold">Dibuat Oleh (Data Entry)</p>
                        <p id="detailFaqCreator" class="font-semibold text-blue-700 mt-1"></p>
                        <p id="detailFaqCreatedAt" class="text-xs text-gray-500"></p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 uppercase font-semibold">Divalidasi Oleh (Validator)</p>
                        <p id="detailFaqReviewer" class="font-semibold text-green-700 mt-1"></p>
                        <p id="detailFaqReviewedAt" class="text-xs text-gray-500"></p>
                    </div>
                </div>
                <div id="detailCatatanContainer" class="pt-2 border-t hidden">
                    <p class="text-xs text-gray-400 uppercase font-semibold">Catatan Review / Penolakan</p>
                    <div id="detailFaqCatatan" class="bg-red-50 text-red-700 border border-red-200 p-3 rounded-lg text-xs mt-1"></div>
                </div>
            </div>
            <div class="p-4 bg-gray-50 border-t flex justify-end flex-shrink-0">
                <button type="button" onclick="closeModal('modalDetailFaq')" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm font-medium rounded-lg">Tutup</button>
            </div>
        </div>
    </div>

    <!-- JAVASCRIPT HANDLERS -->
    <script>
        const performaChartData = {
            topQuestions: @json($chartTopQuestions),
            monthlyTrend: @json($chartMonthlyTrend),
            categoryViews: @json($chartCategoryViews)
        };
        let performaChartsInitialized = false;

        function initPerformaCharts() {
            if (performaChartsInitialized || typeof Chart === 'undefined') {
                return;
            }
            performaChartsInitialized = true;

            const topCanvas = document.getElementById('chartTopQuestions');
            if (topCanvas && performaChartData.topQuestions.length > 0) {
                new Chart(topCanvas, {
                    type: 'bar',
                    data: {
                        labels: performaChartData.topQuestions.map(item => item.label),
                        datasets: [{
                            label: 'Mahasiswa Unik (Views)',
                            data: performaChartData.topQuestions.map(item => item.views),
                            backgroundColor: '#f97316',
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    title: (items) => {
                                        const idx = items[0].dataIndex;
                                        return performaChartData.topQuestions[idx]?.full_question || '';
                                    }
                                }
                            }
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: { precision: 0 }
                            }
                        }
                    }
                });
            }

            const catCanvas = document.getElementById('chartCategoryViews');
            if (catCanvas && performaChartData.categoryViews.some(item => item.views > 0)) {
                const palette = ['#2563eb', '#f97316', '#10b981', '#8b5cf6', '#ef4444', '#06b6d4', '#eab308'];
                new Chart(catCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: performaChartData.categoryViews.map(item => item.nama),
                        datasets: [{
                            data: performaChartData.categoryViews.map(item => item.views),
                            backgroundColor: performaChartData.categoryViews.map((_, i) => palette[i % palette.length]),
                            borderWidth: 2,
                            borderColor: '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right',
                                labels: { boxWidth: 12 }
                            }
                        }
                    }
                });
            }

            const trendCanvas = document.getElementById('chartMonthlyTrend');
            if (trendCanvas && performaChartData.monthlyTrend.length > 0) {
                new Chart(trendCanvas, {
                    type: 'line',
                    data: {
                        labels: performaChartData.monthlyTrend.map(item => item.label),
                        datasets: [
                            {
                                label: 'Total Pembacaan (Views)',
                                data: performaChartData.monthlyTrend.map(item => item.views),
                                borderColor: '#2563eb',
                                backgroundColor: 'rgba(37, 99, 235, 0.12)',
                                fill: true,
                                tension: 0.3
                            },
                            {
                                label: 'Mahasiswa Aktif Unik',
                                data: performaChartData.monthlyTrend.map(item => item.unique_mahasiswa),
                                borderColor: '#f97316',
                                backgroundColor: 'rgba(249, 115, 22, 0.12)',
                                fill: false,
                                tension: 0.3
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { precision: 0 }
                            }
                        }
                    }
                });
            }
        }

        function switchTab(tabName) {
            const validTabs = ['faq', 'performa', 'users', 'kategori', 'saran'];
            if (!validTabs.includes(tabName)) tabName = 'faq';

            document.querySelectorAll('.tab-content').forEach(el => {
                el.classList.add('hidden');
                el.classList.remove('block');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('bg-blue-600', 'text-white', 'shadow-sm');
                btn.classList.add('text-gray-600', 'hover:bg-gray-100');
            });

            document.getElementById('content-' + tabName).classList.remove('hidden');
            document.getElementById('content-' + tabName).classList.add('block');

            const activeBtn = document.getElementById('tab-' + tabName);
            activeBtn.classList.add('bg-blue-600', 'text-white', 'shadow-sm');
            activeBtn.classList.remove('text-gray-600', 'hover:bg-gray-100');

            if (tabName === 'performa') {
                initPerformaCharts();
            }

            // Simpan tab aktif ke localStorage agar tetap bertahan saat refresh
            localStorage.setItem('superadmin_active_tab', tabName);
        }

        // Pulihkan tab aktif saat halaman dimuat/di-refresh
        (function restoreActiveTab() {
            const urlParams = new URLSearchParams(window.location.search);

            if (urlParams.has('performa_page') || urlParams.has('periode') || urlParams.has('kategori_performa')) {
                switchTab('performa');
            } else if (urlParams.has('user_page')) {
                switchTab('users');
            } else if (urlParams.has('saran_page')) {
                switchTab('saran');
            } else if (urlParams.has('faq_page') || urlParams.has('search') || urlParams.has('kategori') || urlParams.has('status')) {
                switchTab('faq');
            } else {
                const savedTab = localStorage.getItem('superadmin_active_tab') || 'faq';
                switchTab(savedTab);
            }
        })();

        function openModal(id) {
            const m = document.getElementById(id);
            m.classList.remove('hidden');
            m.classList.add('flex');
        }
        function closeModal(id) {
            const m = document.getElementById(id);
            m.classList.add('hidden');
            m.classList.remove('flex');
        }

        function openModalUser() {
            document.getElementById('modalUserTitle').innerText = 'Tambah User Staff Baru';
            document.getElementById('formUser').action = "{{ route('superadmin.users.store') }}";
            document.getElementById('methodUser').value = 'POST';
            document.getElementById('userName').value = '';
            document.getElementById('userEmail').value = '';
            document.getElementById('userPassword').value = '';
            document.getElementById('userPassword').required = true;
            document.getElementById('pwdHint').innerText = '';
            openModal('modalUser');
        }

        function openModalEditUser(user) {
            document.getElementById('modalUserTitle').innerText = 'Edit User Staff';
            document.getElementById('formUser').action = `/superadmin/users/${user.id}`;
            document.getElementById('methodUser').value = 'PUT';
            document.getElementById('userName').value = user.name;
            document.getElementById('userEmail').value = user.email;
            document.getElementById('userRoleId').value = user.role_id;
            document.getElementById('userPassword').value = '';
            document.getElementById('userPassword').required = false;
            document.getElementById('pwdHint').innerText = '(Kosongkan jika tidak diubah)';
            openModal('modalUser');
        }

        function openModalKategori() {
            document.getElementById('modalKategoriTitle').innerText = 'Tambah Kategori Baru';
            document.getElementById('formKategori').action = "{{ route('superadmin.kategori.store') }}";
            document.getElementById('methodKategori').value = 'POST';
            document.getElementById('kategoriNama').value = '';
            document.getElementById('kategoriDeskripsi').value = '';
            openModal('modalKategori');
        }

        function openModalEditKategori(kat) {
            document.getElementById('modalKategoriTitle').innerText = 'Edit Kategori';
            document.getElementById('formKategori').action = `/superadmin/kategori/${kat.id}`;
            document.getElementById('methodKategori').value = 'PUT';
            document.getElementById('kategoriNama').value = kat.nama;
            document.getElementById('kategoriDeskripsi').value = kat.deskripsi || '';
            openModal('modalKategori');
        }

        function openModalEditFaq(item) {
            if (item.status !== 'published') return;
            document.getElementById('formFaq').action = `/superadmin/pertanyaan/${item.id}`;
            document.getElementById('faqKategoriId').value = item.kategori_id;
            document.getElementById('faqPertanyaan').value = item.pertanyaan;
            document.getElementById('faqJawaban').value = item.jawaban;
            openModal('modalFaq');
        }

        function openModalDetailFaq(item) {
            document.getElementById('detailFaqKategori').innerText = item.kategori ? item.kategori.nama : '-';
            document.getElementById('detailFaqPertanyaan').innerText = item.pertanyaan;
            document.getElementById('detailFaqJawaban').innerText = item.jawaban;
            document.getElementById('detailFaqCreator').innerText = item.creator ? item.creator.name : 'Tidak diketahui';
            document.getElementById('detailFaqCreatedAt').innerText = item.created_at ? new Date(item.created_at).toLocaleString('id-ID') : '-';

            document.getElementById('detailFaqReviewer').innerText = item.reviewer ? item.reviewer.name : 'Belum Diverifikasi';
            document.getElementById('detailFaqReviewedAt').innerText = item.reviewed_at ? new Date(item.reviewed_at).toLocaleString('id-ID') : '-';

            const catatanContainer = document.getElementById('detailCatatanContainer');
            if (item.catatan_review) {
                document.getElementById('detailFaqCatatan').innerText = item.catatan_review;
                catatanContainer.classList.remove('hidden');
            } else {
                catatanContainer.classList.add('hidden');
            }

            openModal('modalDetailFaq');
        }
    </script>
</body>
</html>