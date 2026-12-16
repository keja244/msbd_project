<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use App\Models\UlasanWebsite;
use App\Services\TrafficService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        TrafficService::catatKunjungan($request);

        $beritaTerbaru = Berita::tayang()->terbaru()->take(3)->get();

        $prestasiMingguIni = Berita::tayang()->where('kategori', 'prestasi')
            ->mingguIni()->terbaru()->take(3)->get();

        if ($prestasiMingguIni->isEmpty()) {
            $prestasiMingguIni = Berita::tayang()->where('kategori', 'prestasi')
                ->terbaru()->take(3)->get();
        }

        $ulasanWebsite = collect();
        $totalUlasanWebsite = 0;
        $rataRatingUlasan = null;

        if (Schema::hasTable('ulasan_website')) {
            $base = UlasanWebsite::query()->where('status', 'Tampil');
            $totalUlasanWebsite = (clone $base)->count();
            $rataRatingUlasan = $totalUlasanWebsite > 0
                ? round((float) (clone $base)->avg('rating'), 1)
                : null;
            $ulasanWebsite = (clone $base)->orderByDesc('ulasan_id')->take(6)->get();
        }

        return view('index', compact(
            'beritaTerbaru',
            'prestasiMingguIni',
            'ulasanWebsite',
            'totalUlasanWebsite',
            'rataRatingUlasan'
        ));
    }
}
