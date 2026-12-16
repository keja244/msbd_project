<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RencanaPembelajaran extends Model
{
    use SoftDeletes;

    protected $table = 'rencana_pembelajaran';

    protected $primaryKey = 'rpm_id';

    protected $fillable = [
        'user_id',
        'mata_pelajaran',
        'tingkat',
        'judul',
        'semester',
        'tahun_ajaran',
        'deskripsi',
        'gambar',
        'file_silabus',
        'file_rpm',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
