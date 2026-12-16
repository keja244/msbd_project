@extends('survei.layout.utama')

@section('title', 'Kelola OSIS - SMAN 2 Medan')

@section('isi')
<section class="mb-6">
    <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-2">
        Manajemen Organisasi Siswa
    </div>
    <h1 class="text-[1.75rem] sm:text-[2.25rem] font-extrabold leading-[1.15] mb-2 text-gray-900 dark:text-white">
        Kelola <span class="text-smanda-green-dark dark:text-smanda-yellow">OSIS</span>
    </h1>
    <p class="text-sm text-gray-500 dark:text-gray-400">
        Kelola data pengurus, kegiatan OSIS, serta profil resmi halaman OSIS SMA Negeri 2 Medan secara terpisah dari ekstrakurikuler.
    </p>
</section>

@if (session('success'))
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-sm font-medium">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-6 p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<!-- Kartu Statistik -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Data OSIS</div>
        <div class="text-2xl font-extrabold text-gray-900 dark:text-white mt-1">{{ $totalItems }}</div>
    </div>
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-400">Pengurus / Anggota</div>
        <div class="text-2xl font-extrabold text-smanda-green-dark dark:text-smanda-green mt-1">{{ $totalPengurus }}</div>
    </div>
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-400">Program &amp; Kegiatan</div>
        <div class="text-2xl font-extrabold text-blue-600 dark:text-blue-400 mt-1">{{ $totalKegiatan }}</div>
    </div>
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
        <div class="text-xs font-bold uppercase tracking-wider text-gray-400">Status Aktif</div>
        <div class="text-2xl font-extrabold text-amber-600 dark:text-amber-400 mt-1">{{ $totalAktif }}</div>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
    <!-- Daftar Pengurus & Kegiatan OSIS -->
    <div class="xl:col-span-2 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
            <h2 class="text-base font-extrabold text-gray-900 dark:text-white">Daftar Pengurus &amp; Kegiatan OSIS</h2>
            <span class="text-xs text-gray-400">{{ $totalItems }} data</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-5 py-3">Nama / Kegiatan</th>
                        <th class="px-5 py-3">Kategori</th>
                        <th class="px-5 py-3">Jabatan / Tanggal</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($items as $row)
                        @php
                            $fotoVal = $row->foto ?? null;
                            $fotoUrl = $fotoVal ? \App\Support\UploadGambar::resolveUrl($fotoVal) : null;
                        @endphp
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($fotoUrl)
                                        <img src="{{ $fotoUrl }}" alt="{{ $row->judul }}" class="w-10 h-10 rounded-lg object-cover border border-gray-200 dark:border-gray-700 shrink-0">
                                    @else
                                        <div class="w-10 h-10 rounded-lg bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark font-bold flex items-center justify-center shrink-0">
                                            {{ mb_strtoupper(mb_substr($row->judul, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-bold text-gray-900 dark:text-white">{{ $row->judul }}</div>
                                        @if($row->periode)
                                            <div class="text-xs text-gray-400">Periode {{ $row->periode }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $row->kategori === 'pengurus' ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-300' }}">
                                    {{ ucfirst($row->kategori) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-600 dark:text-gray-300">
                                <div>{{ $row->jabatan_divisi ?? '-' }}</div>
                                @if($row->tanggal_kegiatan)
                                    <div class="text-gray-400">{{ $row->tanggal_kegiatan }}</div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 rounded-md text-xs font-bold {{ $row->status === 'Aktif' ? 'bg-emerald-50 text-smanda-green-dark dark:bg-emerald-900/30 dark:text-smanda-green' : 'bg-gray-100 text-gray-600' }}">
                                    {{ $row->status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <a href="{{ route('survei.dashboard.osis.edit', $row->id) }}"
                                   class="px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-600 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('survei.dashboard.osis.destroy', $row->id) }}" class="inline"
                                      data-sv-confirm data-sv-confirm-tone="danger"
                                      data-sv-confirm-title="Hapus Data OSIS?"
                                      data-sv-confirm-message="Data &quot;{{ $row->judul }}&quot; akan dihapus dari daftar OSIS."
                                      data-sv-confirm-ok="Ya, Hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 dark:border-red-800 text-xs font-bold text-red-600 dark:text-red-400 hover:bg-red-50">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-gray-400">Belum ada data pengurus atau kegiatan OSIS.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Form Tambah Data OSIS -->
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
        <h2 class="text-base font-extrabold text-gray-900 dark:text-white mb-4">Tambah Pengurus / Kegiatan OSIS</h2>
        <form method="POST" enctype="multipart/form-data" action="{{ route('survei.dashboard.osis.store') }}" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Nama Pengurus / Judul Kegiatan *</label>
                <input type="text" name="judul" required value="{{ old('judul') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Kategori *</label>
                    <select name="kategori" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                        <option value="pengurus" @selected(old('kategori', 'pengurus') === 'pengurus')>Pengurus</option>
                        <option value="kegiatan" @selected(old('kategori') === 'kegiatan')>Kegiatan</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Status *</label>
                    <select name="status" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                        <option value="Aktif">Aktif</option>
                        <option value="Nonaktif">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Jabatan / Sekbid</label>
                    <input type="text" name="jabatan_divisi" value="{{ old('jabatan_divisi') }}" placeholder="Ketua / Sekbid Humas" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Periode</label>
                    <input type="text" name="periode" value="{{ old('periode', '2026/2027') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tanggal Kegiatan (Opsional)</label>
                <input type="date" name="tanggal_kegiatan" value="{{ old('tanggal_kegiatan') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
            </div>
            @include('survei.components.gambar-field', [
                'id' => 'osis_foto',
                'label' => 'Foto (Opsional)',
                'fileName' => 'foto',
                'urlName' => 'foto_url',
                'currentValue' => null,
                'placeholder' => 'uploads/osis/foto.jpg atau https://...',
            ])
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Deskripsi</label>
                <textarea name="deskripsi" rows="2" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">{{ old('deskripsi') }}</textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold transition">
                Simpan Data OSIS
            </button>
        </form>
    </div>
</div>

<!-- Profil Halaman OSIS -->
@php
    $osisMeta = $osis && $osis->metadata ? json_decode($osis->metadata, true) : [];
@endphp
<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
    <h2 class="text-base font-extrabold text-gray-900 dark:text-white mb-4">Profil &amp; Informasi Halaman Publik OSIS</h2>
    <form method="POST" action="{{ route('survei.dashboard.osis.profil.update') }}" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Judul Halaman *</label>
            <input type="text" name="judul" required value="{{ old('judul', $osis->judul ?? 'OSIS SMA Negeri 2 Medan') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Subjudul</label>
            <input type="text" name="subjudul" value="{{ old('subjudul', $osis->subjudul ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Periode Kepengurusan</label>
            <input type="text" name="periode" value="{{ old('periode', $osisMeta['periode'] ?? '2026/2027') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Ketua OSIS</label>
            <input type="text" name="ketua" value="{{ old('ketua', $osisMeta['ketua'] ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Visi OSIS</label>
            <input type="text" name="visi" value="{{ old('visi', $osisMeta['visi'] ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        </div>
        <div class="md:col-span-2">
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Deskripsi &amp; Program Kerja *</label>
            <textarea name="isi" rows="4" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">{{ old('isi', $osis->isi ?? '') }}</textarea>
        </div>
        <div class="md:col-span-2 flex justify-end">
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold transition">
                Simpan Profil OSIS
            </button>
        </div>
    </form>
</div>
@endsection
