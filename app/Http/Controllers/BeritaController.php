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

        $berita = Berita::tayang()
            ->when($kategori, fn ($q) => $q->where('kategori', $kategori))
            ->terbaru()
            ->paginate(9)
            ->withQueryString();

        return view('berita.index', compact('berita', 'kategori'));
    }

    public function show(string $slug)
    {
        $berita = Berita::tayang()->where('slug', $slug)->firstOrFail();

        $terkait = Berita::tayang()
            ->where('kategori', $berita->kategori)
            ->where('id', '!=', $berita->id)
            ->terbaru()
            ->take(3)
            ->get();

        return view('berita.show', compact('berita', 'terkait'));
    }
}