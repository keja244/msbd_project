<?php

namespace App\Http\Controllers\Survei;

use App\Http\Controllers\Controller;
use App\Support\DataSurvei;
use Illuminate\Support\Facades\DB;

class WelcomeController extends Controller
{
    public function index()
    {
        $aktif = DataSurvei::surveiAktif();

        // View mengharapkan field 'selesai' (alias tanggal_selesai).
        $periode = $aktif ? (object) [
            'semester' => $aktif->semester,
            'tahun_ajaran' => $aktif->tahun_ajaran,
            'selesai' => $aktif->tanggal_selesai,
        ] : null;

        $kategori = DB::table('kategori_responden')
            ->select('kategori_id', 'nama', 'wajib')
            ->orderBy('kategori_id')
            ->get();

        return view('survei.publik.welcome', compact('periode', 'kategori'));
    }
}
