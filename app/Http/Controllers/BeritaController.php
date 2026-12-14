<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use Illuminate\Http\Request;

class BeritaController extends Controller
{
    public function index(Request $request)
    {
        $kategori = $request->query('kategori');
        if (! is_string($kategori) || ! isset(Berita::KATEGORI[$kategori])) {
            $kategori = null;
        }

        $cari = trim((string) $request->query('q', ''));

        $berita = Berita::tayang()
            ->with('user:user_id,nama_lengkap')
            ->when($kategori, fn ($q) => $q->where('kategori', $kategori))
            ->when($cari !== '', function ($q) use ($cari): void {
                $like = '%'.addcslashes($cari, '%_\\').'%';
                $q->where(function ($sub) use ($like): void {
                    $sub->where('judul', 'like', $like)
                        ->orWhere('konten', 'like', $like);
                });
            })
            ->terbaru()
            ->paginate(9)
            ->withQueryString();

        return view('berita.index', compact('berita', 'kategori', 'cari'));
    }

    public function show(string $slug)
    {
        $berita = Berita::tayang()
            ->with('user:user_id,nama_lengkap')
            ->where('slug', $slug)
            ->firstOrFail();

        $terkait = Berita::tayang()
            ->where('kategori', $berita->kategori)
            ->where('berita_id', '!=', $berita->berita_id)
            ->terbaru()
            ->take(3)
            ->get();

        return view('berita.show', compact('berita', 'terkait'));
    }
}
