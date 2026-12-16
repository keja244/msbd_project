<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KelulusanSiswa extends Model
{
    use SoftDeletes;

    protected $table = 'kelulusan_siswa';

    protected $fillable = [
        'nama',
        'nisn',
        'kelas_jurusan',
        'status_lulus',
        'nomor_surat',
        'keterangan',
    ];
}
