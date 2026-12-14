<?php

namespace App\Http\Controllers\Survei\Konten;

use App\Http\Controllers\Controller;
use App\Support\UploadGambar;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ArtikelKontenController extends Controller
{
    public function index(): View
    {
        $items = DB::table('artikel')
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->orderByDesc('artikel_id')
            ->paginate(12);

        return view('survei.dashboard.konten.artikel', [
            'mode' => 'index',
            'items' => $items,
        ]);
    }

    public function create(): View
    {
        return view('survei.dashboard.konten.artikel', [
            'mode' => 'create',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'kategori' => ['required', 'string', 'max:60'],
            'penulis' => ['nullable', 'string', 'max:100'],
            'ringkasan' => ['nullable', 'string', 'max:500'],
            'konten' => ['required', 'string'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gambar_url' => ['nullable', 'string', 'max:255'],
            'gambar_utama' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:Draft,Published'],
        ]);

        $gambarPath = UploadGambar::simpan(
            $request,
            'artikel',
            'gambar',
            'gambar_url',
            UploadGambar::sanitizePathOrUrl($data['gambar_utama'] ?? null) ?? 'images/slide1.jpeg'
        );

        DB::table('artikel')->insert([
            'user_id' => session('survei.user_id'),
            'judul' => $data['judul'],
            'slug' => $this->uniqueSlug($data['judul']),
            'kategori' => $data['kategori'],
            'penulis' => $data['penulis'] ?: session('survei.nama'),
            'ringkasan' => $data['ringkasan'] ?? null,
            'konten' => $data['konten'],
            'gambar_utama' => $gambarPath ?: 'images/slide1.jpeg',
            'status' => $data['status'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('survei.dashboard.konten.artikel.index')
            ->with('success', 'Artikel berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $item = DB::table('artikel')
            ->where('artikel_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        return view('survei.dashboard.konten.artikel', [
            'mode' => 'edit',
            'item' => $item,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $item = DB::table('artikel')
            ->where('artikel_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'kategori' => ['required', 'string', 'max:60'],
            'penulis' => ['nullable', 'string', 'max:100'],
            'ringkasan' => ['nullable', 'string', 'max:500'],
            'konten' => ['required', 'string'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gambar_url' => ['nullable', 'string', 'max:255'],
            'gambar_utama' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:Draft,Published'],
        ]);

        $fallbackGambar = UploadGambar::sanitizePathOrUrl($data['gambar_utama'] ?? null) ?? $item->gambar_utama ?? 'images/slide1.jpeg';
        $gambarPath = UploadGambar::simpan($request, 'artikel', 'gambar', 'gambar_url', $fallbackGambar);

        DB::table('artikel')
            ->where('artikel_id', $id)
            ->update([
                'judul' => $data['judul'],
                'slug' => $this->uniqueSlug($data['judul'], $id),
                'kategori' => $data['kategori'],
                'penulis' => $data['penulis'] ?: session('survei.nama'),
                'ringkasan' => $data['ringkasan'] ?? null,
                'konten' => $data['konten'],
                'gambar_utama' => $gambarPath ?: 'images/slide1.jpeg',
                'status' => $data['status'],
                'updated_at' => now(),
            ]);

        return redirect()->route('survei.dashboard.konten.artikel.index')
            ->with('success', 'Artikel berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::table('artikel')
            ->where('artikel_id', $id)
            ->update(['deleted_at' => now(), 'updated_at' => now()]);

        return redirect()->route('survei.dashboard.konten.artikel.index')
            ->with('success', 'Artikel berhasil dihapus.');
    }

    private function uniqueSlug(string $judul, ?int $ignoreId = null): string
    {
        $base = Str::slug($judul) ?: 'artikel';
        $slug = $base;
        $counter = 2;

        while (
            DB::table('artikel')
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('artikel_id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
