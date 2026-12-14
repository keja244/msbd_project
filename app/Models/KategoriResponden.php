<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class KategoriResponden extends Model
{
    protected $table = 'kategori_responden';

    protected $primaryKey = 'kategori_id';

    public $timestamps = false;

    protected $fillable = [
        'nama',
        'deskripsi',
        'wajib',
    ];

    protected $casts = [
        'wajib' => 'boolean',
    ];

    public function partisipasi(): HasMany
    {
        return $this->hasMany(
            Partisipasi::class,
            'kategori_id',
            'kategori_id'
        );
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(
            Jawaban::class,
            'kategori_id',
            'kategori_id'
        );
    }

    public function pertanyaan(): BelongsToMany
    {
        return $this->belongsToMany(
            Pertanyaan::class,
            'pertanyaan_kategori',
            'kategori_id',
            'pertanyaan_id',
            'kategori_id',
            'pertanyaan_id'
        );
    }
}
