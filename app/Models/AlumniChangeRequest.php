<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlumniChangeRequest extends Model
{
    protected $table = 'alumni_change_requests';

    protected $fillable = [
        'jenis_pengajuan',
        'alumni_id',
        'nis',
        'nisn',
        'nama_alumni',
        'data_lama',
        'data_baru',
        'alasan',
        'status',
        'reviewed_by',
        'reviewed_at',
        'catatan_admin',
    ];

    protected $casts = [
        'data_lama' => 'array',
        'data_baru' => 'array',
        'reviewed_at' => 'datetime',
    ];

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by', 'user_id');
    }
}
