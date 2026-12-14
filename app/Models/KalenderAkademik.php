<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class KalenderAkademik extends Model
{
    use SoftDeletes;

    protected $table = 'kalender_akademik';

    protected $primaryKey = 'kalender_id';

    protected $fillable = [
        'user_id',
        'judul',
        'tanggal_mulai',
        'tanggal_selesai',
        'kategori',
        'tahun_ajaran',
        'deskripsi',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
