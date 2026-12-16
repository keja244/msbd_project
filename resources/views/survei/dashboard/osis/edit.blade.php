@extends('survei.layout.utama')

@section('title', 'Edit Data OSIS - SMAN 2 Medan')

@section('isi')
<section class="mb-6 flex items-center justify-between gap-4">
    <div>
        <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Kelola OSIS</div>
        <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">Edit Data OSIS</h1>
    </div>
    <a href="{{ route('survei.dashboard.osis.index') }}" class="px-4 py-2 rounded-lg border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-600 dark:text-gray-300">
        &larr; Kembali
    </a>
</section>

@if ($errors->any())
    <div class="mb-5 p-4 rounded-xl bg-red-50 dark:bg-red-900/30 border border-red-200 text-red-700 dark:text-red-300 text-sm">
        <ul class="list-disc pl-5 space-y-1">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" enctype="multipart/form-data" action="{{ route('survei.dashboard.osis.update', $item->id) }}"
      class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm max-w-2xl space-y-4">
    @csrf
    @method('PUT')

    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Nama Pengurus / Judul Kegiatan *</label>
        <input type="text" name="judul" required value="{{ old('judul', $item->judul) }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Kategori *</label>
            <select name="kategori" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                <option value="pengurus" @selected(old('kategori', $item->kategori) === 'pengurus')>Pengurus</option>
                <option value="kegiatan" @selected(old('kategori', $item->kategori) === 'kegiatan')>Kegiatan</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Status *</label>
            <select name="status" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                <option value="Aktif" @selected(old('status', $item->status) === 'Aktif')>Aktif</option>
                <option value="Nonaktif" @selected(old('status', $item->status) === 'Nonaktif')>Nonaktif</option>
            </select>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Jabatan / Sekbid</label>
            <input type="text" name="jabatan_divisi" value="{{ old('jabatan_divisi', $item->jabatan_divisi) }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Periode</label>
            <input type="text" name="periode" value="{{ old('periode', $item->periode) }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tanggal Kegiatan</label>
            <input type="date" name="tanggal_kegiatan" value="{{ old('tanggal_kegiatan', $item->tanggal_kegiatan) }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
    </div>

    @include('survei.components.gambar-field', [
        'id' => 'osis_edit_foto',
        'label' => 'Foto (Opsional)',
        'fileName' => 'foto',
        'urlName' => 'foto_url',
        'currentValue' => $item->foto ?? null,
        'placeholder' => 'uploads/osis/foto.jpg atau https://...',
    ])

    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Deskripsi</label>
        <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">{{ old('deskripsi', $item->deskripsi) }}</textarea>
    </div>

    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
        <a href="{{ route('survei.dashboard.osis.index') }}" class="px-5 py-2.5 rounded-lg border border-gray-200 text-sm font-bold">Batal</a>
        <button type="submit" class="px-5 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold">Perbarui Data OSIS</button>
    </div>
</form>
@endsection
