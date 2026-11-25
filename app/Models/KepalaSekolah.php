<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KepalaSekolah extends Model
{
    protected $table = 'kepala_sekolah';

    protected $fillable = [
        'nama',
        'nip',
        'foto',
        'sambutan',
        'periode_mulai',
        'periode_selesai',
        'is_aktif',
    ];
}