@extends('survei.layout.utama')

@section('title', 'Kelola Galeri Foto & Video - SMAN 2 Medan')

@section('isi')
@if($mode === 'index')
<section class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div>
        <div class="text-smanda-green-dark dark:text-smanda-green text-xs font-bold uppercase tracking-[0.15em] mb-1">Portal Sekolah</div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">Galeri <span class="text-smanda-green-dark dark:text-smanda-yellow">Foto &amp; Video</span></h1>
    </div>
    <a href="{{ route('survei.dashboard.konten.galeri.create') }}" class="px-4 py-2.5 rounded-lg bg-smanda-green-dark hover:bg-smanda-green text-white text-sm font-bold shadow-sm">+ Tambah Media</a>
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
                    <th class="px-5 py-3">Tipe</th>
                    <th class="px-5 py-3">Kategori</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($items as $row)
                <tr>
                    <td class="px-5 py-3.5 font-semibold text-gray-900 dark:text-white">{{ $row->judul }}</td>
                    <td class="px-5 py-3.5 uppercase text-xs font-bold">{{ $row->tipe }}</td>
                    <td class="px-5 py-3.5 text-gray-600 dark:text-gray-300">{{ $row->kategori }}</td>
                    <td class="px-5 py-3.5"><span class="px-2.5 py-0.5 rounded-md text-xs font-bold {{ $row->status === 'Published' ? 'bg-emerald-50 text-smanda-green-dark' : 'bg-gray-100 text-gray-600' }}">{{ $row->status }}</span></td>
                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                        <a href="{{ route('survei.dashboard.konten.galeri.edit', $row->galeri_media_id) }}" class="px-3 py-1.5 rounded-lg border border-gray-200 text-xs font-bold">Edit</a>
                        <form method="POST" action="{{ route('survei.dashboard.konten.galeri.destroy', $row->galeri_media_id) }}" class="inline"
                              data-sv-confirm data-sv-confirm-tone="danger"
                              data-sv-confirm-title="Hapus Media Galeri?"
                              data-sv-confirm-message="Media &quot;{{ $row->judul }}&quot; akan dihapus dari galeri."
                              data-sv-confirm-ok="Ya, Hapus">
                            @csrf @method('DELETE')
                            <button type="submit" class="px-3 py-1.5 rounded-lg border border-red-200 text-xs font-bold text-red-600">Hapus</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-gray-400">Belum ada media galeri.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-gray-100 dark:border-gray-700">{{ $items->links() }}</div>
</div>
@else
<section class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900 dark:text-white">{{ $mode === 'create' ? 'Tambah' : 'Edit' }} Media Galeri</h1>
</section>
<form method="POST" enctype="multipart/form-data" action="{{ $mode === 'create' ? route('survei.dashboard.konten.galeri.store') : route('survei.dashboard.konten.galeri.update', $item->galeri_media_id) }}" class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 rounded-xl p-6 shadow-sm max-w-3xl space-y-4">
    @csrf
    @if($mode === 'edit') @method('PUT') @endif
    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Judul Media *</label>
        <input type="text" name="judul" required value="{{ old('judul', $item->judul ?? '') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Tipe *</label>
            <select name="tipe" required class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
                <option value="foto" @selected(old('tipe', $item->tipe ?? 'foto') === 'foto')>Foto</option>
                <option value="video" @selected(old('tipe', $item->tipe ?? '') === 'video')>Video</option>
            </select>
        </div>
        <div>
            <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Kategori *</label>
            <input type="text" name="kategori" required value="{{ old('kategori', $item->kategori ?? 'Kegiatan') }}" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">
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
        'id' => 'galeri_media',
        'label' => 'File Media (Foto / Video)',
        'fileName' => 'media_file',
        'urlName' => 'path_file',
        'currentValue' => $item->path_file ?? null,
        'accept' => 'image/jpeg,image/png,image/jpg,image/webp,video/mp4,video/webm',
        'hint' => 'Format: JPG, JPEG, PNG, WEBP, MP4, WEBM (Maksimal 20MB).',
        'placeholder' => 'uploads/galeri/foto.jpg atau https://...',
    ])
    @include('survei.components.gambar-field', [
        'id' => 'galeri_poster',
        'label' => 'Poster Video (Opsional)',
        'fileName' => 'poster_file',
        'urlName' => 'poster',
        'currentValue' => $item->poster ?? null,
        'placeholder' => 'uploads/galeri/poster/cover.jpg atau https://...',
    ])
    <div>
        <label class="block text-xs font-bold uppercase text-gray-500 mb-1">Deskripsi</label>
        <textarea name="deskripsi" rows="3" class="w-full rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900/60 text-sm px-3.5 py-2.5">{{ old('deskripsi', $item->deskripsi ?? '') }}</textarea>
    </div>
    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
        <a href="{{ route('survei.dashboard.konten.galeri.index') }}" class="px-5 py-2.5 rounded-lg border border-gray-200 text-sm font-bold">Batal</a>
        <button type="submit" class="px-5 py-2.5 rounded-lg bg-smanda-green-dark text-white text-sm font-bold hover:bg-smanda-green">Simpan</button>
    </div>
</form>
@endif
@endsection
