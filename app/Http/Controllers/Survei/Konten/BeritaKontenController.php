<?php

namespace App\Http\Controllers\Survei\Konten;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BeritaKontenController extends Controller
{
    private const KATEGORI = ['Prestasi', 'Pengumuman', 'Akademik', 'Ekstrakurikuler'];

    public function index(): View
    {
        $items = DB::table('berita')
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->orderByDesc('berita_id')
            ->paginate(12);

        return view('survei.dashboard.konten.berita', [
            'mode' => 'index',
            'items' => $items,
            'kategoriList' => self::KATEGORI,
        ]);
    }

    public function create(): View
    {
        return view('survei.dashboard.konten.berita', [
            'mode' => 'create',
            'kategoriList' => self::KATEGORI,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', 'in:'.implode(',', self::KATEGORI)],
            'status' => ['required', 'in:Draft,Published'],
            'konten' => ['required', 'string'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gambar_url' => ['nullable', 'string', 'max:255'],
        ]);

        $gambarPath = $this->simpanGambar($request, $data['gambar_url'] ?? null);

        DB::table('berita')->insert([
            'user_id' => session('survei.user_id'),
            'judul' => $data['judul'],
            'slug' => $this->uniqueSlug($data['judul']),
            'kategori' => $data['kategori'],
            'status' => $data['status'],
            'konten' => $data['konten'],
            'gambar_utama' => $gambarPath,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()->route('survei.dashboard.konten.berita.index')
            ->with('success', 'Berita berhasil ditambahkan.');
    }

    public function edit(int $id): View
    {
        $item = DB::table('berita')
            ->where('berita_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        return view('survei.dashboard.konten.berita', [
            'mode' => 'edit',
            'item' => $item,
            'kategoriList' => self::KATEGORI,
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $item = DB::table('berita')
            ->where('berita_id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(! $item, 404);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', 'in:'.implode(',', self::KATEGORI)],
            'status' => ['required', 'in:Draft,Published'],
            'konten' => ['required', 'string'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'gambar_url' => ['nullable', 'string', 'max:255'],
        ]);

        $gambarPath = $this->simpanGambar($request, $data['gambar_url'] ?? $item->gambar_utama);

        DB::table('berita')
            ->where('berita_id', $id)
            ->update([
                'judul' => $data['judul'],
                'slug' => $this->uniqueSlug($data['judul'], $id),
                'kategori' => $data['kategori'],
                'status' => $data['status'],
                'konten' => $data['konten'],
                'gambar_utama' => $gambarPath,
                'updated_at' => now(),
            ]);

        return redirect()->route('survei.dashboard.konten.berita.index')
            ->with('success', 'Berita berhasil diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        DB::table('berita')
            ->where('berita_id', $id)
            ->update(['deleted_at' => now(), 'updated_at' => now()]);

        return redirect()->route('survei.dashboard.konten.berita.index')
            ->with('success', 'Berita berhasil dihapus.');
    }

    private function simpanGambar(Request $request, ?string $fallback): ?string
    {
        if (! $request->hasFile('gambar')) {
            return $fallback ?: null;
        }

        $dir = public_path('uploads/berita');
        if (! File::exists($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $file = $request->file('gambar');
        $nama = time().'_'.preg_replace('/[^A-Za-z0-9._-]/', '_', $file->getClientOriginalName());
        $file->move($dir, $nama);

        return 'uploads/berita/'.$nama;
    }

    private function uniqueSlug(string $judul, ?int $ignoreId = null): string
    {
        $base = Str::slug($judul) ?: 'berita';
        $slug = $base;
        $counter = 2;

        while (
            DB::table('berita')
                ->where('slug', $slug)
                ->when($ignoreId !== null, fn ($q) => $q->where('berita_id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.$counter++;
        }

        return $slug;
    }
}
