@extends('survei.layout.utama')

@section('title', 'Kelola Prestasi Sekolah - SMAN 2 Medan')

@section('isi')
@if($mode === 'index')
<section class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Kesiswaan &amp; Portal</div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">Manajemen <span class="text-smanda-green-dark dark:text-smanda-yellow">Prestasi</span></h1>
    </div>
    <a href="{{ route('survei.dashboard.konten.prestasi.create') }}" class="px-4 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold shadow-sm">+ Tambah Prestasi</a>
</section>

<!-- Ringkasan Statistik Otomatis 3 Bagian Utama -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-4 shadow-sm">
        <div class="text-[11px] font-bold uppercase text-gray-400">Internasional</div>
        <div class="text-2xl font-extrabold text-amber-600 mt-1">{{ $ringkasan->total_internasional }}</div>
    </div>
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-4 shadow-sm">
        <div class="text-[11px] font-bold uppercase text-gray-400">Nasional</div>
        <div class="text-2xl font-extrabold text-smanda-green-dark dark:text-smanda-green mt-1">{{ $ringkasan->total_nasional }}</div>
    </div>
    <div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-4 shadow-sm">
        <div class="text-[11px] font-bold uppercase text-gray-400">Regional (Provinsi &amp; Kabupaten)</div>
        <div class="text-2xl font-extrabold text-blue-600 mt-1">{{ ($ringkasan->total_provinsi ?? 0) + ($ringkasan->total_kabupaten ?? 0) }}</div>
    </div>
</div>

@if (session('success'))
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 text-emerald-700 dark:text-emerald-300 text-sm">{{ session('success') }}</div>
@endif

<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-5 py-3">Kejuaraan</th>
                    <th class="px-5 py-3">Tingkat</th>
                    <th class="px-5 py-3">Juara</th>
                    <th class="px-5 py-3">Tahun</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($items as $row)
                <tr>
                    <td class="px-5 py-3.5">
                        <div class="font-semibold text-gray-900 dark:text-white">{{ $row->nama_kejuaraan }}</div>
                        <div class="text-xs text-gray-500">{{ $row->penyelenggara ?? '-' }}</div>
                    </td>
                    <td class="px-5 py-3.5 text-gray-700 dark:text-gray-300">{{ $row->tingkat }}</td>
                    <td class="px-5 py-3.5 font-semibold text-smanda-green-dark dark:text-smanda-green">{{ $row->juara }}</td>
                    <td class="px-5 py-3.5 tabular-nums">{{ $row->tahun }}</td>
                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                        <a href="{{ route('survei.dashboard.konten.prestasi.edit', $row->prestasi_id) }}" class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-bold">Edit</a>
                        <form method="POST" action="{{ route('survei.dashboard.konten.prestasi.destroy', $row->prestasi_id) }}" class="inline"
                              data-sv-confirm data-sv-confirm-tone="danger"
                              data-sv-confirm-title="Hapus Data Prestasi?"
                              data-sv-confirm-message="Prestasi &quot;{{ $row->nama_kejuaraan }}&quot; akan dihapus dari daftar."
                              data-sv-confirm-ok="Ya, Hapus">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-xs font-bold text-red-600">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-400">Belum ada data prestasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-gray-100 dark:border-gray-700">{{ $items->links() }}</div>
</div>
@else
<section class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $mode === 'create' ? 'Tambah' : 'Edit' }} Prestasi</h1>
</section>
<form method="POST" enctype="multipart/form-data" action="{{ $mode === 'create' ? route('survei.dashboard.konten.prestasi.store') : route('survei.dashboard.konten.prestasi.update', $item->prestasi_id) }}" class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm max-w-2xl space-y-4">
    @csrf
    @if($mode === 'edit') @method('PUT') @endif
    @if ($errors->any())
        <div class="p-3 rounded-lg bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Nama Kejuaraan *</label>
        <input type="text" name="nama_kejuaraan" required value="{{ old('nama_kejuaraan', $item->nama_kejuaraan ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tingkat *</label>
            <select name="tingkat" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                @foreach($tingkatList as $t)
                    <option value="{{ $t }}" @selected(old('tingkat', $item->tingkat ?? '') === $t)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Juara / Medali *</label>
            <input type="text" name="juara" required value="{{ old('juara', $item->juara ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tahun *</label>
            <input type="number" name="tahun" required min="2000" max="2100" value="{{ old('tahun', $item->tahun ?? date('Y')) }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Penyelenggara</label>
            <input type="text" name="penyelenggara" value="{{ old('penyelenggara', $item->penyelenggara ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Ekskul Terkait (Opsional)</label>
            <select name="ekskul_id" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                <option value="">-- Akademik / Non-Ekskul --</option>
                @foreach($ekskulList as $ek)
                    <option value="{{ $ek->ekskul_master_id }}" @selected(old('ekskul_id', $item->ekskul_id ?? '') == $ek->ekskul_master_id)>{{ $ek->nama_ekskul }}</option>
                @endforeach
            </select>
        </div>
    </div>
    @include('survei.components.gambar-field', [
        'id' => 'prestasi_foto',
        'label' => 'Foto Dokumentasi / Sertifikat (Opsional)',
        'fileName' => 'foto',
        'urlName' => 'foto_url',
        'currentValue' => $item->foto ?? null,
        'placeholder' => 'uploads/prestasi/foto.jpg atau https://...',
    ])
    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Keterangan</label>
        <textarea name="keterangan" rows="3" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">{{ old('keterangan', $item->keterangan ?? '') }}</textarea>
    </div>
    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
        <a href="{{ route('survei.dashboard.konten.prestasi.index') }}" class="px-5 py-2.5 rounded-lg border border-gray-200 text-sm font-bold">Batal</a>
        <button type="submit" class="px-5 py-2.5 rounded-lg bg-smanda-green-dark text-white text-sm font-bold hover:bg-smanda-green">Simpan</button>
    </div>
</form>
@endif
@endsection
