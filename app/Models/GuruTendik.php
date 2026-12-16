<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GuruTendik extends Model
{
    protected $table = 'guru_tendik';

    protected $primaryKey = 'tendik_id';

    protected $fillable = [
        'user_id',
        'nip',
        'nama_lengkap',
        'jenis_kelamin',
        'jabatan',
        'bidang_studi',
        'no_telepon',
        'foto',
        'status',
    ];

    protected $casts = [
        'deleted_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function partisipasi(): HasMany
    {
        return $this->hasMany(
            Partisipasi::class,
            'guru_tendik_id',
            'tendik_id'
        );
    }
}
