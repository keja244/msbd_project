<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pertanyaan extends Model
{
    protected $table = 'pertanyaan';

    protected $primaryKey = 'pertanyaan_id';

    protected $fillable = [
        'survei_id',
        'aspek_id',
        'teks_pertanyaan',
        'jenis',
        'urutan',
        'inti',
        'aktif',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'inti' => 'boolean',
        'aktif' => 'boolean',
        'deleted_at' => 'datetime',
    ];

    public function survei(): BelongsTo
    {
        return $this->belongsTo(Survei::class, 'survei_id', 'survei_id');
    }

    public function aspek(): BelongsTo
    {
        return $this->belongsTo(Aspek::class, 'aspek_id', 'aspek_id');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(Jawaban::class, 'pertanyaan_id', 'pertanyaan_id');
    }

    public function opsi(): HasMany
    {
        return $this->hasMany(PertanyaanOpsi::class, 'pertanyaan_id', 'pertanyaan_id');
    }

    public function kategori(): BelongsToMany
    {
        return $this->belongsToMany(
            KategoriResponden::class,
            'pertanyaan_kategori',
            'pertanyaan_id',
            'kategori_id',
            'pertanyaan_id',
            'kategori_id'
        );
    }

    public function targetResponden(): BelongsToMany
    {
        return $this->belongsToMany(
            TargetResponden::class,
            'pertanyaan_target_responden',
            'pertanyaan_id',
            'target_responden_id',
            'pertanyaan_id',
            'target_responden_id'
        );
    }
}
