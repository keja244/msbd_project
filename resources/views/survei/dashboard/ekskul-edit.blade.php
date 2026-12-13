@extends('survei.layout.utama')

@section('title', 'Edit Ekstrakurikuler - SMAN 2 Medan')

@section('isi')
<section class="mb-6">
    <a href="{{ route('survei.dashboard.ekskul.index') }}" class="text-xs font-bold uppercase tracking-wider text-smanda-green-dark hover:underline">
        &larr; Kembali ke Dashboard Kepala Ekskul
    </a>
    <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white mt-2">
        Edit Ekstrakurikuler: {{ $ekskul->nama_ekskul }}
    </h1>
</section>

<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm max-w-2xl">
    <form method="POST" action="{{ route('survei.dashboard.ekskul.update', $ekskul->ekskul_master_id) }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Nama Ekskul *</label>
            <input type="text" name="nama_ekskul" required value="{{ old('nama_ekskul', $ekskul->nama_ekskul) }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Kategori *</label>
                <select name="kategori_ekskul" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                    @foreach($kategoriList as $kat)
                        <option value="{{ $kat }}" @selected(old('kategori_ekskul', $ekskul->kategori_ekskul) === $kat)>{{ $kat }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Pembina</label>
                <select name="pembina_id" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                    <option value="">-- Pilih Pembina --</option>
                    @foreach($pembinaList as $pem)
                        <option value="{{ $pem->tendik_id }}" @selected(old('pembina_id', $ekskul->pembina_id) == $pem->tendik_id)>{{ $pem->nama_lengkap }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Jadwal Latihan</label>
                <input type="text" name="jadwal_latihan" value="{{ old('jadwal_latihan', $ekskul->jadwal_latihan) }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Lokasi Latihan</label>
                <input type="text" name="lokasi_latihan" value="{{ old('lokasi_latihan', $ekskul->lokasi_latihan) }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Visi</label>
            <textarea name="visi" rows="2" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">{{ old('visi', $ekskul->visi) }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Misi</label>
            <textarea name="misi" rows="2" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">{{ old('misi', $ekskul->misi) }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Deskripsi</label>
            <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">{{ old('deskripsi', $ekskul->deskripsi) }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Status *</label>
            <select name="status" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                <option value="Aktif" @selected(old('status', $ekskul->status) === 'Aktif')>Aktif</option>
                <option value="Nonaktif" @selected(old('status', $ekskul->status) === 'Nonaktif')>Nonaktif</option>
            </select>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
            <a href="{{ route('survei.dashboard.ekskul.index') }}" class="px-5 py-2.5 rounded-lg border border-gray-200 text-sm font-bold">Batal</a>
            <button type="submit" class="px-5 py-2.5 rounded-lg bg-smanda-green-dark text-white text-sm font-bold hover:bg-smanda-green">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
