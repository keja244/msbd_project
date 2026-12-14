<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class RekapRataRataIkmPerAspek extends Model
{
    protected $table = 'v_rekap_rata_rata_ikm_per_aspek';

    public $timestamps = false;

    public static function berdasarkanSurvei($surveiId)
    {
        return DB::table('v_rekap_rata_rata_ikm_per_aspek')
            ->where('survei_id', $surveiId)
            ->orderBy('aspek_id')
            ->get();
    }
}