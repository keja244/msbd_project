<?php

namespace App\Http\Controllers;

use App\Models\Berita;

class HomeController extends Controller
{
    public function index()
    {
        $beritaTerbaru = Berita::tayang()->terbaru()->take(3)->get();

        $prestasiMingguIni = Berita::tayang()->where('kategori', 'prestasi')
            ->mingguIni()->terbaru()->take(3)->get();

        if ($prestasiMingguIni->isEmpty()) {
            $prestasiMingguIni = Berita::tayang()->where('kategori', 'prestasi')
                ->terbaru()->take(3)->get();
        }

        return view('index', compact('beritaTerbaru', 'prestasiMingguIni'));
    }
}