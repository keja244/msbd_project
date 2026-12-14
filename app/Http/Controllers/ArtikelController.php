<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ArtikelController extends Controller
{
    public function index()
    {
        $artikels = [];

        if (Schema::hasTable('artikel')) {
            $artikels = DB::table('artikel')
                ->where('status', 'Published')
                ->whereNull('deleted_at')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn ($a) => [
                    'judul' => $a->judul,
                    'slug' => $a->slug,
                    'kategori' => $a->kategori,
                    'penulis' => $a->penulis ?? 'Tim Redaksi',
                    'ringkasan' => $a->ringkasan ?? '',
                    'konten' => $a->konten,
                    'gambar' => $a->gambar_utama ?? 'images/slide1.jpeg',
                    'tanggal' => $a->created_at,
                ])
                ->all();
        }

        return view('informasi.artikel', compact('artikels'));
    }

    public function show(string $slug)
    {
        $row = Schema::hasTable('artikel')
            ? DB::table('artikel')
                ->where('slug', $slug)
                ->where('status', 'Published')
                ->whereNull('deleted_at')
                ->first()
            : null;

        abort_if($row === null, 404);

        $artikel = [
            'judul' => $row->judul,
            'slug' => $row->slug,
            'kategori' => $row->kategori,
            'penulis' => $row->penulis ?? 'Tim Redaksi',
            'ringkasan' => $row->ringkasan ?? '',
            'konten' => $row->konten,
            'gambar' => $row->gambar_utama ?? 'images/slide1.jpeg',
            'tanggal' => $row->created_at,
        ];

        $terkait = DB::table('artikel')
            ->where('status', 'Published')
            ->where('kategori', $row->kategori)
            ->where('artikel_id', '!=', $row->artikel_id)
            ->whereNull('deleted_at')
            ->orderByDesc('created_at')
            ->take(3)
            ->get()
            ->map(fn ($a) => [
                'judul' => $a->judul,
                'slug' => $a->slug,
                'kategori' => $a->kategori,
                'gambar' => $a->gambar_utama ?? 'images/slide1.jpeg',
                'tanggal' => $a->created_at,
            ])
            ->all();

        return view('informasi.artikel-detail', compact('artikel', 'terkait'));
    }
}
