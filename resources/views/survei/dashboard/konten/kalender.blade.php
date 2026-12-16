@extends('survei.layout.utama')

@section('title', 'Kelola Kalender Akademik - SMAN 2 Medan')

@section('isi')
<section class="mb-6">
    <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Manajemen Kurikulum</div>
    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">
        Kelola <span class="text-smanda-green-dark dark:text-smanda-yellow">Kalender Akademik</span>
    </h1>
</section>

@if (session('success'))
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 text-emerald-700 dark:text-emerald-300 text-sm">{{ session('success') }}</div>
@endif

@if ($errors->any())
    <div class="mb-5 p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm">
        <ul class="list-disc pl-5 space-y-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm mb-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 mb-3">
        <div>
            <h2 class="text-base font-extrabold text-gray-900 dark:text-white">Import Massal Kalender Akademik (CSV)</h2>
            <p class="text-xs text-gray-500 dark:text-gray-400">Header wajib: <code>judul,tanggal_mulai,kategori,tahun_ajaran</code> (opsional: <code>tanggal_selesai,deskripsi</code>). Format tanggal: <code>YYYY-MM-DD</code>.</p>
        </div>
        <a href="{{ route('survei.dashboard.konten.kalender.template') }}" class="px-3.5 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 shrink-0">
            Unduh Template CSV
        </a>
    </div>
    <form method="POST" action="{{ route('survei.dashboard.konten.kalender.import') }}" enctype="multipart/form-data" class="flex flex-col sm:flex-row sm:items-center gap-3">
        @csrf
        <input type="file" name="csv_file" accept=".csv,text/csv" required
               class="flex-1 text-xs text-gray-600 dark:text-gray-300 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-smanda-green/15 file:text-smanda-green-dark cursor-pointer border border-gray-200 dark:border-gray-700 rounded-lg p-1.5">
        <button type="submit" class="px-4 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-xs font-bold uppercase tracking-wider shrink-0">
            Import CSV
        </button>
    </form>
</div>

<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
    <h2 class="text-base font-extrabold text-gray-900 dark:text-white mb-4">Tambah Agenda Kalender Akademik</h2>

    <form method="POST" action="{{ route('survei.dashboard.konten.kalender.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 mb-6 pb-6 border-b border-gray-100 dark:border-gray-700">
        @csrf
        <input type="text" name="judul" required placeholder="Judul Agenda *" class="lg:col-span-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        <input type="date" name="tanggal_mulai" required class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        <input type="date" name="tanggal_selesai" class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        <select name="kategori" required class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
            <option value="akademik">Akademik</option>
            <option value="ujian">Ujian</option>
            <option value="libur">Libur</option>
            <option value="kegiatan">Kegiatan</option>
        </select>
        <input type="text" name="tahun_ajaran" required value="2026/2027" class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        <input type="text" name="deskripsi" placeholder="Deskripsi singkat (opsional)" class="lg:col-span-5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        <button type="submit" class="rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold px-4 py-2">+ Tambah</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Agenda</th>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Tahun Ajaran</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($kegiatanList as $keg)
                <tr>
                    <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">{{ $keg->judul }}</td>
                    <td class="px-4 py-3 text-xs tabular-nums">{{ $keg->tanggal_mulai?->format('Y-m-d') }} @if($keg->tanggal_selesai && $keg->tanggal_selesai != $keg->tanggal_mulai) s/d {{ $keg->tanggal_selesai?->format('Y-m-d') }} @endif</td>
                    <td class="px-4 py-3 uppercase text-xs font-bold">{{ $keg->kategori }}</td>
                    <td class="px-4 py-3">{{ $keg->tahun_ajaran }}</td>
                    <td class="px-4 py-3 text-right">
                        <form method="POST" action="{{ route('survei.dashboard.konten.kalender.destroy', $keg->kalender_id) }}"
                              data-sv-confirm data-sv-confirm-tone="danger"
                              data-sv-confirm-title="Hapus Agenda Kalender?"
                              data-sv-confirm-message="Agenda &quot;{{ $keg->judul }}&quot; akan dihapus dari kalender akademik."
                              data-sv-confirm-ok="Ya, Hapus">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1 rounded-lg border border-red-200 text-xs font-bold text-red-600">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400">Belum ada agenda kalender akademik.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
