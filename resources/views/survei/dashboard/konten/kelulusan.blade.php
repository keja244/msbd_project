@extends('survei.layout.utama')

@section('title', 'Kelola Pengumuman Kelulusan - SMAN 2 Medan')

@section('isi')
<section class="mb-6">
    <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Manajemen Akademik &amp; Kesiswaan</div>
    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">
        Kelola <span class="text-smanda-green-dark dark:text-smanda-yellow">Pengumuman Kelulusan</span>
    </h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
        Atur jadwal pembukaan pengumuman kelulusan dan kelola daftar kelulusan siswa (input manual maupun impor Excel).
    </p>
</section>

@if (session('success'))
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 text-emerald-700 dark:text-emerald-300 text-sm">{{ session('success') }}</div>
@endif

@if ($errors->any())
    <div class="mb-5 p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 text-red-700 dark:text-red-300 text-sm">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $jadwalAktif = (bool) ($meta['jadwal_aktif'] ?? false);
    $waktuStr = $meta['waktu_pengumuman'] ?? null;
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
    <!-- Pengaturan Jadwal Pengumuman -->
    <div class="lg:col-span-2 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="text-base font-extrabold text-gray-900 dark:text-white">Pengaturan Jadwal Buka Pengumuman</h2>
            <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $jadwalAktif && $waktuStr ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                {{ $jadwalAktif && $waktuStr ? 'Jadwal Aktif' : 'Belum Dijadwalkan' }}
            </span>
        </div>

        <form method="POST" action="{{ route('survei.dashboard.konten.kelulusan.jadwal') }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Judul Halaman *</label>
                    <input type="text" name="judul" required value="{{ old('judul', $konten->judul ?? 'Pengumuman Kelulusan Siswa') }}"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Subjudul</label>
                    <input type="text" name="subjudul" value="{{ old('subjudul', $konten->subjudul ?? 'SMA Negeri 2 Medan') }}"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tanggal &amp; Jam Buka (WIB)</label>
                    <input type="datetime-local" name="waktu_pengumuman"
                           value="{{ $waktuStr ? str_replace(' ', 'T', substr($waktuStr, 0, 16)) : '' }}"
                           class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
                <label class="flex items-center gap-2.5 p-2.5 rounded-lg border border-gray-200 dark:border-gray-700 cursor-pointer">
                    <input type="checkbox" name="jadwal_aktif" value="1" @checked($jadwalAktif) class="rounded text-smanda-green-dark focus:ring-smanda-green">
                    <span class="text-xs font-bold text-gray-700 dark:text-gray-200">Aktifkan Jadwal Pengumuman</span>
                </label>
            </div>

            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Catatan / Pengantar Halaman</label>
                <textarea name="isi" rows="2" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">{{ old('isi', $konten->isi ?? 'Masukkan Nama Lengkap dan NISN Anda untuk melihat hasil kelulusan resmi SMA Negeri 2 Medan.') }}</textarea>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button type="submit" class="px-5 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-xs font-bold">
                    Simpan Jadwal
                </button>
                <button type="submit" name="reset_jadwal" value="1"
                        onclick="return confirm('Reset jadwal pengumuman? Halaman publik akan menampilkan pesan bahwa waktu pengumuman belum dimulai.')"
                        class="px-4 py-2.5 rounded-lg border border-amber-300 text-amber-700 hover:bg-amber-50 dark:border-amber-700 dark:text-amber-300 text-xs font-bold">
                    Reset Jadwal
                </button>
            </div>
        </form>
    </div>

    <!-- Import Excel Kelulusan -->
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm flex flex-col justify-between">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-smanda-green-dark dark:text-smanda-green">Impor Massal</span>
            <h2 class="text-base font-extrabold text-gray-900 dark:text-white mt-0.5 mb-2">Import Data Kelulusan</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400 mb-4 leading-relaxed">
                Gunakan kolom terpisah: <code>nama</code>, <code>nisn</code>, <code>kelas_jurusan</code>, <code>status_lulus</code> (Lulus / Tidak Lulus), <code>nomor_surat</code>, <code>keterangan</code>.
            </p>
            <a href="{{ route('survei.dashboard.konten.kelulusan.template-excel') }}"
               class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-smanda-green text-smanda-green-dark dark:text-smanda-green hover:bg-smanda-green hover:text-white text-xs font-bold transition-colors mb-4">
                &darr; Download Template Excel (.xlsx)
            </a>
        </div>

        <form method="POST" enctype="multipart/form-data" action="{{ route('survei.dashboard.konten.kelulusan.import-excel') }}" class="space-y-3">
            @csrf
            <input type="file" name="excel_file" accept=".xlsx,.csv,.txt" required
                   class="w-full text-xs text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700 rounded-lg p-1.5 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-smanda-green-dark cursor-pointer">
            <button type="submit" class="w-full py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-xs font-bold">
                Upload &amp; Import Excel
            </button>
        </form>
    </div>
</div>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <!-- Form Tambah Manual -->
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm self-start">
        <h2 class="text-base font-extrabold text-gray-900 dark:text-white mb-4">Tambah Data Kelulusan</h2>
        <form method="POST" action="{{ route('survei.dashboard.konten.kelulusan.store') }}" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Nama Lengkap *</label>
                <input type="text" name="nama" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">NISN *</label>
                    <input type="text" name="nisn" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Kelas / Jurusan</label>
                    <input type="text" name="kelas_jurusan" placeholder="XII IPA 1" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-2.5">
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Status *</label>
                    <select name="status_lulus" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                        <option value="Lulus">Lulus</option>
                        <option value="Tidak Lulus">Tidak Lulus</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Nomor Surat</label>
                    <input type="text" name="nomor_surat" placeholder="421.3/..." class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Keterangan</label>
                <textarea name="keterangan" rows="2" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-xs font-bold">
                + Simpan Data Kelulusan
            </button>
        </form>
    </div>

    <!-- Tabel Daftar Kelulusan -->
    <div class="xl:col-span-2 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <h2 class="text-base font-extrabold text-gray-900 dark:text-white">Daftar Siswa Kelulusan ({{ $items->total() }})</h2>
            <form method="GET" action="{{ route('survei.dashboard.konten.kelulusan.index') }}" class="flex gap-2">
                <input type="search" name="q" value="{{ $cari }}" placeholder="Cari nama / NISN..."
                       class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-xs px-3 py-2">
                <button type="submit" class="px-3.5 py-2 rounded-lg bg-smanda-green-dark text-white text-xs font-bold">Cari</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Nama &amp; NISN</th>
                        <th class="px-4 py-3">Kelas / Jurusan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Nomor Surat</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($items as $row)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-bold text-gray-900 dark:text-white">{{ $row->nama }}</div>
                                <div class="text-xs text-gray-500 tabular-nums">NISN: {{ $row->nisn }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">{{ $row->kelas_jurusan ?? '-' }}</td>
                            <td class="px-4 py-3">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $row->status_lulus === 'Lulus' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300' : 'bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300' }}">
                                    {{ $row->status_lulus }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-gray-600 dark:text-gray-300">{{ $row->nomor_surat ?? '-' }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <form method="POST" action="{{ route('survei.dashboard.konten.kelulusan.destroy', $row->id) }}" class="inline"
                                      data-sv-confirm data-sv-confirm-tone="danger"
                                      data-sv-confirm-title="Hapus Data Kelulusan?"
                                      data-sv-confirm-message="Data kelulusan &quot;{{ $row->nama }}&quot; akan dihapus."
                                      data-sv-confirm-ok="Ya, Hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1 rounded-lg border border-red-200 text-xs font-bold text-red-600">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-gray-400">Belum ada data kelulusan siswa.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($items->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-gray-700">{{ $items->links() }}</div>
        @endif
    </div>
</div>
@endsection
