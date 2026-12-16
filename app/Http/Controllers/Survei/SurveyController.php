<?php

namespace App\Http\Controllers\Survei;

use Illuminate\Support\Facades\DB;

class SurveyController extends Controller
{
    public function welcome()
    {
        $periode = DB::table('periode')->where('status', 'buka')->first();
        $kategori = DB::table('kategori_responden')->orderByDesc('wajib')->orderBy('id')->get();

        return view('survei.publik.welcome', compact('periode', 'kategori'));
    }
}