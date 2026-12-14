<?php

namespace App\Http\Controllers;

use App\Support\PrestasiStatistik;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PrestasiController extends Controller
{
    public function index()
    {
        $prestasiList = Schema::hasTable('prestasi')
            ? DB::table('prestasi as pr')
                ->leftJoin('ekskul_master as em', 'em.ekskul_master_id', '=', 'pr.ekskul_id')
                ->whereNull('pr.deleted_at')
                ->select('pr.*', 'em.nama_ekskul')
                ->orderByDesc('pr.tahun')
                ->orderByDesc('pr.prestasi_id')
                ->get()
            : collect();

        $ringkasanPrestasi = PrestasiStatistik::ringkasan();
        $statistikTahunan = PrestasiStatistik::perTahun();

        return view('akademik.prestasi', compact(
            'prestasiList',
            'ringkasanPrestasi',
            'statistikTahunan'
        ));
    }
}
