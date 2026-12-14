<?php

namespace App\Http\Controllers\Survei\Konten;

use App\Http\Controllers\Controller;
use App\Support\UploadGambar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class GaleriKontenController extends Controller
{
    public function index(): View
    {
        $items = DB::table('galeri_media')
            ->whereNull('deleted_at')
            ->orderByDesc('galeri_media_id')
            ->paginate(12);

        return view('survei.dashboard.konten.galeri', [
            'mode' => 'index',
            'items' => $items,
        ]);
    }

    public function create(): View
    {
        return view('survei.dashboard.konten.galeri', [
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'tipe' => ['required', 'in:foto,video'],
            'kategori' => ['required', 'string', 'max:60'],
            'path_file' => ['nullable', 'string', 'max:255'],
            'media_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,mp4,webm', 'max:20480'],
            'poster_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'poster' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['required', 'in:Draft,Published'],
        ]);

        $path = $this->simpanMedia($request, UploadGambar::sanitizePathOrUrl($data['path_file'] ?? '') ?? '');
        if ($path === '') {
            return back()->withInput()->withErrors([
                'path_file' => 'Harap unggah file atau isi URL/path media.',
            ]);
        }

        $posterPath = UploadGambar::simpan($request, 'galeri/poster', 'poster_file', 'poster', null);

        DB::table('galeri_media')->insert([
            'user_id' => session('survei.user_id'),
            'judul' => $data['judul'],
            'tipe' => $data['tipe'],
            'kategori' => $data['kategori'],
            'path_file' => $path,
            'poster' => $posterPath,
            'deskripsi' => $data['deskripsi'] ?? null,
            'status' => $data['status'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('survei.dashboard.konten.galeri.index')
            ->with('success', 'Item galeri berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $item = DB::table('galeri_media')
            ->where('galeri_media_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        return view('survei.dashboard.konten.galeri', [
            'mode' => 'edit',
            'item' => $item,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $item = DB::table('galeri_media')
            ->where('galeri_media_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'tipe' => ['required', 'in:foto,video'],
            'kategori' => ['required', 'string', 'max:60'],
            'path_file' => ['nullable', 'string', 'max:255'],
            'media_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,mp4,webm', 'max:20480'],
            'poster_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'poster' => ['nullable', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'status' => ['required', 'in:Draft,Published'],
        ]);

        $safeFallbackPath = UploadGambar::sanitizePathOrUrl($data['path_file'] ?? null) ?? $item->path_file;
        $path = $this->simpanMedia($request, $safeFallbackPath);
        $posterPath = UploadGambar::simpan($request, 'galeri/poster', 'poster_file', 'poster', $item->poster);

        DB::table('galeri_media')
            ->where('galeri_media_id', $id)
            ->update([
                'judul' => $data['judul'],
                'tipe' => $data['tipe'],
                'kategori' => $data['kategori'],
                'path_file' => $path,
                'poster' => $posterPath,
                'deskripsi' => $data['deskripsi'] ?? null,
                'status' => $data['status'],
                'updated_at' => now(),
            ]);

        return redirect()->route('survei.dashboard.konten.galeri.index')
            ->with('success', 'Item galeri berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::table('galeri_media')
            ->where('galeri_media_id', $id)
            ->update(['deleted_at' => now(), 'updated_at' => now()]);

        return redirect()->route('survei.dashboard.konten.galeri.index')
            ->with('success', 'Item galeri berhasil dihapus.');
    }

    private function simpanMedia(Request $request, string $fallback): string
    {
        if (! $request->hasFile('media_file')) {
            return trim($fallback);
        }

        $dir = public_path('uploads/galeri');
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $file = $request->file('media_file');
        $nama = time().'_'.preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $file->move($dir, $nama);

        return 'uploads/galeri/'.$nama;
    }
}
