<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Jawaban extends Model
{
    protected $table = 'jawaban';

    protected $primaryKey = 'jawaban_id';

    public $timestamps = false;

    protected $fillable = [
        'survei_id',
        'partisipasi_id',
        'pertanyaan_id',
        'opsi_id',
        'kategori_id',
        'skor',
        'isian',
    ];

    protected $casts = [
        'skor' => 'integer',
    ];

    public function survei(): BelongsTo
    {
        return $this->belongsTo(Survei::class, 'survei_id', 'survei_id');
    }

    public function partisipasi(): BelongsTo
    {
        return $this->belongsTo(Partisipasi::class, 'partisipasi_id', 'partisipasi_id');
    }

    public function pertanyaan(): BelongsTo
    {
        return $this->belongsTo(Pertanyaan::class, 'pertanyaan_id', 'pertanyaan_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(
            KategoriResponden::class,
            'kategori_id',
            'kategori_id'
        );
    }

    public function opsi(): BelongsTo
    {
        return $this->belongsTo(
            PertanyaanOpsi::class,
            'opsi_id',
            'opsi_id'
        );
    }
}
