@extends('survei.layout.utama')

@section('title', 'Kelola Direktori Guru & Pegawai - SMAN 2 Medan')

@section('isi')
@if($mode === 'index')
<section class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Direktori Sekolah</div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">Guru &amp; <span class="text-smanda-green-dark dark:text-smanda-yellow">Pegawai</span></h1>
    </div>
    <a href="{{ route('survei.dashboard.konten.guru.create') }}" class="px-4 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold shadow-sm">+ Tambah Guru / Pegawai</a>
</section>

@if (session('success'))
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 text-emerald-700 dark:text-emerald-300 text-sm">{{ session('success') }}</div>
@endif

<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-5 py-3">Guru / Pegawai</th>
                    <th class="px-5 py-3">NIP</th>
                    <th class="px-5 py-3">Jabatan</th>
                    <th class="px-5 py-3">Bidang Studi</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($items as $row)
                @php
                    $fotoVal = $row->foto ?? null;
                    $fotoAda = $fotoVal && (str_starts_with($fotoVal, 'http://') || str_starts_with($fotoVal, 'https://') || file_exists(public_path($fotoVal)));
                    $statusVal = $row->status ?? 'Aktif';
                @endphp
                <tr>
                    <td class="px-5 py-3.5">
                        <div class="flex items-center gap-3">
                            @if($fotoAda)
                                <img src="{{ str_starts_with($fotoVal, 'http') ? $fotoVal : asset($fotoVal) }}" alt="{{ $row->nama_lengkap }}" class="w-10 h-10 rounded-full object-cover shrink-0 border border-gray-200">
                            @else
                                <div class="w-10 h-10 rounded-full bg-emerald-50 dark:bg-emerald-900/30 text-smanda-green-dark font-bold flex items-center justify-center shrink-0">
                                    {{ mb_strtoupper(mb_substr($row->nama_lengkap, 0, 1)) }}
                                </div>
                            @endif
                            <div>
                                <div class="font-semibold text-gray-900 dark:text-white">{{ $row->nama_lengkap }}</div>
                                <div class="text-xs text-gray-400">{{ $row->no_telepon ?? '-' }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-3.5 tabular-nums text-gray-600 dark:text-gray-300">{{ $row->nip }}</td>
                    <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ $row->jabatan }}</td>
                    <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ $row->bidang_studi ?? '-' }}</td>
                    <td class="px-5 py-3.5"><span class="px-2.5 py-0.5 rounded-md text-xs font-bold {{ $statusVal === 'Aktif' ? 'bg-emerald-50 text-smanda-green-dark' : ($statusVal === 'Purnabakti' ? 'bg-amber-50 text-amber-700' : 'bg-gray-100 text-gray-600') }}">{{ $statusVal }}</span></td>
                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                        <a href="{{ route('survei.dashboard.konten.guru.edit', $row->tendik_id) }}" class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-bold">Edit</a>
                        <form method="POST" action="{{ route('survei.dashboard.konten.guru.destroy', $row->tendik_id) }}" class="inline"
                              data-sv-confirm data-sv-confirm-tone="danger"
                              data-sv-confirm-title="Hapus Data Guru / Pegawai?"
                              data-sv-confirm-message="Data &quot;{{ $row->nama_lengkap }}&quot; akan dihapus dari direktori."
                              data-sv-confirm-ok="Ya, Hapus">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-xs font-bold text-red-600">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-5 py-8 text-center text-gray-400">Belum ada data guru/pegawai.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-gray-100 dark:border-gray-700">{{ $items->links() }}</div>
</div>
@else
<section class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $mode === 'create' ? 'Tambah' : 'Edit' }} Guru / Pegawai</h1>
</section>
<form method="POST" enctype="multipart/form-data" action="{{ $mode === 'create' ? route('survei.dashboard.konten.guru.store') : route('survei.dashboard.konten.guru.update', $item->tendik_id) }}" class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm max-w-2xl space-y-4">
    @csrf
    @if($mode === 'edit') @method('PUT') @endif
    @if ($errors->any())
        <div class="p-3 rounded-lg bg-red-50 text-red-700 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">NIP *</label>
            <input type="text" name="nip" required value="{{ old('nip', $item->nip ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Nama Lengkap *</label>
            <input type="text" name="nama_lengkap" required value="{{ old('nama_lengkap', $item->nama_lengkap ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Jenis Kelamin *</label>
            <select name="jenis_kelamin" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                <option value="L" @selected(old('jenis_kelamin', $item->jenis_kelamin ?? 'L') === 'L')>Laki-laki</option>
                <option value="P" @selected(old('jenis_kelamin', $item->jenis_kelamin ?? '') === 'P')>Perempuan</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Jabatan *</label>
            <input type="text" name="jabatan" required value="{{ old('jabatan', $item->jabatan ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Bidang Studi</label>
            <input type="text" name="bidang_studi" value="{{ old('bidang_studi', $item->bidang_studi ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">No. Telepon</label>
            <input type="text" name="no_telepon" value="{{ old('no_telepon', $item->no_telepon ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Status *</label>
            <select name="status" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                <option value="Aktif" @selected(old('status', $item->status ?? 'Aktif') === 'Aktif')>Aktif</option>
                <option value="Purnabakti" @selected(old('status', $item->status ?? '') === 'Purnabakti')>Purnabakti</option>
                <option value="Nonaktif" @selected(old('status', $item->status ?? '') === 'Nonaktif')>Nonaktif</option>
            </select>
        </div>
    </div>
    @include('survei.components.gambar-field', [
        'id' => 'guru_foto',
        'label' => 'Foto Guru / Pegawai (Opsional)',
        'fileName' => 'foto',
        'urlName' => 'foto_url',
        'currentValue' => $item->foto ?? null,
        'placeholder' => 'uploads/guru/foto.jpg atau https://...',
    ])
    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
        <a href="{{ route('survei.dashboard.konten.guru.index') }}" class="px-5 py-2.5 rounded-lg border border-gray-200 text-sm font-bold">Batal</a>
        <button type="submit" class="px-5 py-2.5 rounded-lg bg-smanda-green-dark text-white text-sm font-bold hover:bg-smanda-green">Simpan</button>
    </div>
</form>
@endif
@endsection
