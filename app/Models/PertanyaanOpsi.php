<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PertanyaanOpsi extends Model
{
    protected $table = 'pertanyaan_opsi';

    protected $primaryKey = 'opsi_id';

    public $timestamps = false;

    protected $fillable = [
        'pertanyaan_id',
        'teks_opsi',
        'urutan',
    ];

    protected $casts = [
        'urutan' => 'integer',
    ];

    public function pertanyaan(): BelongsTo
    {
        return $this->belongsTo(
            Pertanyaan::class,
            'pertanyaan_id',
            'pertanyaan_id'
        );
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(
            Jawaban::class,
            'opsi_id',
            'opsi_id'
        );
    }
}

