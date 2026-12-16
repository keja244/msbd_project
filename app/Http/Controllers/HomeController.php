<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use App\Services\GoogleReviewService;
use App\Services\TrafficService;
use Illuminate\Http\Request;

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

        $googleReviews = GoogleReviewService::fetch();

        return view('index', compact('beritaTerbaru', 'prestasiMingguIni', 'googleReviews'));
    }
}