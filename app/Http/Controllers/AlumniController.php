<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AlumniController extends Controller
{
    public function index()
    {
        $perTahun = [];

        if (Schema::hasTable('alumni') && Schema::hasTable('siswa')) {
            $rows = DB::table('alumni as al')
                ->join('siswa as s', 's.siswa_id', '=', 'al.siswa_id')
                ->whereNull('al.deleted_at')
                ->whereNull('s.deleted_at')
                ->select('al.tahun_lulus', 's.nama_lengkap', 's.kelas')
                ->orderByDesc('al.tahun_lulus')
                ->orderBy('s.nama_lengkap')
                ->get();

            foreach ($rows as $row) {
                $tahun = (int) ($row->tahun_lulus ?? date('Y'));
                $perTahun[$tahun][] = [
                    'nama' => (string) $row->nama_lengkap,
                    'tahun' => $tahun,
                    'kelas' => (string) ($row->kelas ?: '-'),
                ];
            }
        }

        if ($perTahun === []) {
            $sekarang = (int) date('Y');
            foreach ([$sekarang, $sekarang - 1, $sekarang - 2] as $th) {
                $perTahun[$th] = [];
            }
        }

        return view('direktori.alumni', compact('perTahun'));
    }
}
