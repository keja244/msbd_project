@extends('survei.layout.utama')

@section('title', 'Kelola Artikel - SMAN 2 Medan')

@section('isi')
@if($mode === 'index')
<section class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Portal Sekolah</div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">Manajemen <span class="text-smanda-green-dark dark:text-smanda-yellow">Artikel</span></h1>
    </div>
    <a href="{{ route('survei.dashboard.konten.artikel.create') }}" class="px-4 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold shadow-sm">+ Tambah Artikel</a>
</section>

@if (session('success'))
    <div class="mb-5 p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 text-emerald-700 dark:text-emerald-300 text-sm">{{ session('success') }}</div>
@endif

<div class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50 dark:bg-gray-900/50 text-xs uppercase text-gray-500">
                <tr>
                    <th class="px-5 py-3">Judul</th>
                    <th class="px-5 py-3">Kategori</th>
                    <th class="px-5 py-3">Penulis</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($items as $row)
                <tr>
                    <td class="px-5 py-3.5 font-semibold text-gray-900 dark:text-white">{{ $row->judul }}</td>
                    <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ $row->kategori }}</td>
                    <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ $row->penulis ?? '-' }}</td>
                    <td class="px-5 py-3.5"><span class="px-2.5 py-0.5 rounded-md text-xs font-bold {{ $row->status === 'Published' ? 'bg-emerald-50 text-smanda-green-dark' : 'bg-gray-100 text-gray-600' }}">{{ $row->status }}</span></td>
                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                        <a href="{{ route('survei.dashboard.konten.artikel.edit', $row->artikel_id) }}" class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-bold">Edit</a>
                        <form method="POST" action="{{ route('survei.dashboard.konten.artikel.destroy', $row->artikel_id) }}" class="inline"
                              data-sv-confirm data-sv-confirm-tone="danger"
                              data-sv-confirm-title="Hapus Artikel?"
                              data-sv-confirm-message="Artikel &quot;{{ $row->judul }}&quot; akan dihapus dari portal."
                              data-sv-confirm-ok="Ya, Hapus">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-xs font-bold text-red-600">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-400">Belum ada artikel.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-gray-100 dark:border-gray-700">{{ $items->links() }}</div>
</div>
@else
<section class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $mode === 'create' ? 'Tambah' : 'Edit' }} Artikel</h1>
</section>
<form method="POST" enctype="multipart/form-data" action="{{ $mode === 'create' ? route('survei.dashboard.konten.artikel.store') : route('survei.dashboard.konten.artikel.update', $item->artikel_id) }}" class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm max-w-3xl space-y-4">
    @csrf
    @if($mode === 'edit') @method('PUT') @endif
    @if ($errors->any())
        <div class="p-3 rounded-lg bg-red-50 dark:bg-red-900/30 border border-red-200 dark:border-red-800 text-red-700 dark:text-red-300 text-sm">
            <ul class="list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif
    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Judul *</label>
        <input type="text" name="judul" required value="{{ old('judul', $item->judul ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Kategori *</label>
            <input type="text" name="kategori" required value="{{ old('kategori', $item->kategori ?? 'Edukasi') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Penulis</label>
            <input type="text" name="penulis" value="{{ old('penulis', $item->penulis ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Status *</label>
            <select name="status" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                <option value="Published" @selected(old('status', $item->status ?? 'Published') === 'Published')>Published</option>
                <option value="Draft" @selected(old('status', $item->status ?? '') === 'Draft')>Draft</option>
            </select>
        </div>
    </div>
    @include('survei.components.gambar-field', [
        'id' => 'artikel_gambar',
        'label' => 'Gambar Utama Artikel',
        'fileName' => 'gambar',
        'urlName' => 'gambar_url',
        'currentValue' => $item->gambar_utama ?? null,
        'placeholder' => 'uploads/artikel/contoh.jpg atau https://...',
    ])
    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Ringkasan</label>
        <textarea name="ringkasan" rows="2" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">{{ old('ringkasan', $item->ringkasan ?? '') }}</textarea>
    </div>
    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Konten *</label>
        <textarea name="konten" rows="6" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">{{ old('konten', $item->konten ?? '') }}</textarea>
    </div>
    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
        <a href="{{ route('survei.dashboard.konten.artikel.index') }}" class="px-5 py-2.5 rounded-lg border border-gray-200 text-sm font-bold">Batal</a>
        <button type="submit" class="px-5 py-2.5 rounded-lg bg-smanda-green-dark text-white text-sm font-bold hover:bg-smanda-green">Simpan</button>
    </div>
</form>
@endif
@endsection
