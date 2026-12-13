<?php

namespace App\Http\Controllers;

use App\Models\KepalaSekolah;

class KepalaSekolahController extends Controller
{
    public function index()
    {
        $kepsek  = KepalaSekolah::where('is_aktif', true)->first();
        $riwayat = KepalaSekolah::where('is_aktif', false)->orderByDesc('periode_mulai')->get();

        return view('halaman.kepala-sekolah', compact('kepsek', 'riwayat'));
    }
}