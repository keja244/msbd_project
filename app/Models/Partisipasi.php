<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partisipasi extends Model
{
    protected $table = 'partisipasi';

    protected $primaryKey = 'partisipasi_id';

    public $timestamps = false;

    protected $fillable = [
        'survei_id',
        'kategori_id',
        'siswa_id',
        'guru_tendik_id',
        'tanggal_isi',
        'ip_address',
        'identitas_hash',
        'responden_tipe',
        'jenis_responden_eksternal',
        'nama_responden',
        'no_hp',
        'saran',
    ];

    protected $casts = [
        'tanggal_isi' => 'datetime',
    ];

    public function survei(): BelongsTo
    {
        return $this->belongsTo(Survei::class, 'survei_id', 'survei_id');
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(
            KategoriResponden::class,
            'kategori_id',
            'kategori_id'
        );
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(
            Jawaban::class,
            'partisipasi_id',
            'partisipasi_id'
        );
    }

    public function siswa(): BelongsTo
    {
        return $this->belongsTo(Siswa::class, 'siswa_id', 'siswa_id');
    }

    public function guruTendik(): BelongsTo
    {
        return $this->belongsTo(
            GuruTendik::class,
            'guru_tendik_id',
            'tendik_id'
        );
    }
}
