<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Siswa extends Model
{
    protected $table = 'siswa';

    protected $primaryKey = 'siswa_id';

    protected $fillable = [
        'user_id',
        'nisn',
        'nis',
        'nama_lengkap',
        'kelas',
        'jenis_kelamin',
        'tahun_masuk',
        'angkatan',
        'status',
    ];

    protected $casts = [
        'tahun_masuk' => 'integer',
        'angkatan' => 'integer',
        'deleted_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function partisipasi(): HasMany
    {
        return $this->hasMany(Partisipasi::class, 'siswa_id', 'siswa_id');
    }
}
