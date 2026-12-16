@extends('survei.layout.utama')

@section('title', 'Kelola SPMB, Akademik & Kalender - SMAN 2 Medan')

@section('isi')
<section class="mb-6">
    <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Manajemen Kurikulum</div>
    <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">
        SPMB, Pembelajaran &amp; <span class="text-smanda-green-dark dark:text-smanda-yellow">Kalender</span>
    </h1>
    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
        Kelola halaman SPMB, Penerimaan Siswa Baru, Pengumuman Siswa, Rencana Pembelajaran, serta Agenda Kalender Akademik.
    </p>
</section>

@if (session('success'))
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 text-emerald-700 dark:text-emerald-300 text-sm">{{ session('success') }}</div>
@endif

@if ($errors->any())
    <div class="mb-5 p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 text-red-700 text-sm">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<!-- Konten Halaman SPMB / Pembelajaran / Pengumuman -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    @foreach($halamanKunci as $kunci => $label)
        @php $konten = $halamanMap[$kunci] ?? null; @endphp
        <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-5 shadow-sm">
            <h2 class="text-base font-extrabold text-gray-900 dark:text-white mb-3">{{ $label }}</h2>
            <form method="POST" action="{{ route('survei.dashboard.konten.akademik.halaman.update', $kunci) }}" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Judul *</label>
                    <input type="text" name="judul" required value="{{ $konten->judul ?? $label }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Subjudul</label>
                    <input type="text" name="subjudul" value="{{ $konten->subjudul ?? '' }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Isi Halaman *</label>
                    <textarea name="isi" rows="4" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">{{ $konten->isi ?? '' }}</textarea>
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-xs font-bold">
                    Simpan {{ $label }}
                </button>
            </form>
        </div>
    @endforeach
</div>

<!-- CRUD Agenda Kalender Akademik -->
<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm">
    <h2 class="text-lg font-extrabold text-gray-900 dark:text-white mb-4">Agenda Kalender Akademik</h2>

    <form method="POST" action="{{ route('survei.dashboard.konten.akademik.kalender.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 mb-6 pb-6 border-b border-gray-100 dark:border-gray-700">
        @csrf
        <input type="text" name="judul" required placeholder="Judul Kegiatan *" class="lg:col-span-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        <input type="date" name="tanggal_mulai" required class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        <input type="date" name="tanggal_selesai" class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        <select name="kategori" required class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
            <option value="Akademik">Akademik</option>
            <option value="Ujian">Ujian</option>
            <option value="Libur">Libur</option>
            <option value="Kesiswaan">Kesiswaan</option>
        </select>
        <input type="text" name="tahun_ajaran" required value="2026/2027" class="rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        <input type="text" name="deskripsi" placeholder="Deskripsi singkat (opsional)" class="lg:col-span-5 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3 py-2">
        <button type="submit" class="rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold px-4 py-2">+ Tambah</button>
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-4 py-3">Kegiatan</th>
                    <th class="px-4 py-3">Tanggal</th>
                    <th class="px-4 py-3">Kategori</th>
                    <th class="px-4 py-3">Tahun Ajaran</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($kegiatanList as $keg)
                <tr>
                    <td class="px-4 py-3 font-semibold text-gray-900 dark:text-white">
                        {{ $keg->judul }}
                        @if($keg->deskripsi)<div class="text-xs font-normal text-gray-500">{{ $keg->deskripsi }}</div>@endif
                    </td>
                    <td class="px-4 py-3 text-xs tabular-nums">{{ $keg->tanggal_mulai }} @if($keg->tanggal_selesai && $keg->tanggal_selesai !== $keg->tanggal_mulai) s/d {{ $keg->tanggal_selesai }} @endif</td>
                    <td class="px-4 py-3">{{ $keg->kategori }}</td>
                    <td class="px-4 py-3">{{ $keg->tahun_ajaran }}</td>
                    <td class="px-4 py-3 text-right">
                        <form method="POST" action="{{ route('survei.dashboard.konten.akademik.kalender.destroy', $keg->kegiatan_id) }}"
                              data-sv-confirm data-sv-confirm-tone="danger"
                              data-sv-confirm-title="Hapus Agenda?"
                              data-sv-confirm-message="Agenda &quot;{{ $keg->judul }}&quot; akan dihapus dari kalender."
                              data-sv-confirm-ok="Ya, Hapus">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1 rounded-lg border border-red-200 text-xs font-bold text-red-600">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-6 text-center text-gray-400">Belum ada agenda kalender.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
