<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Survei extends Model
{
    protected $table = 'survei';

    protected $primaryKey = 'survei_id';

    protected $fillable = [
        'judul_survei',
        'deskripsi',
        'tahun_ajaran',
        'semester',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'created_by',
        'metode_ikm',
        'skala_min',
        'skala_max',
        'faktor_konversi',
    ];

    protected $casts = [
        'tanggal_mulai' => 'date',
        'tanggal_selesai' => 'date',
        'semester' => 'integer',
        'skala_min' => 'integer',
        'skala_max' => 'integer',
        'faktor_konversi' => 'decimal:2',
        'deleted_at' => 'datetime',
    ];

    public function pertanyaan(): HasMany
    {
        return $this->hasMany(
            Pertanyaan::class,
            'survei_id',
            'survei_id'
        );
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(
            Jawaban::class,
            'survei_id',
            'survei_id'
        );
    }

    public function partisipasi(): HasMany
    {
        return $this->hasMany(
            Partisipasi::class,
            'survei_id',
            'survei_id'
        );
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by',
            'user_id'
        );
    }

    // Mengambil seluruh periode survei.
    public static function daftarPeriode()
    {
        return self::whereNull('deleted_at')
            ->orderByDesc('survei_id')
            ->get();
    }

    // Menentukan periode yang sedang dipilih.
    public static function pilihPeriode($surveiId = null)
    {
        $periodes = self::daftarPeriode();

        if ($surveiId) {
            $periode = $periodes->firstWhere(
                'survei_id',
                (int) $surveiId
            );

            if ($periode) {
                return $periode;
            }
        }

        return $periodes->firstWhere('status', 'Aktif')
            ?? $periodes->first();
    }

    // Menghitung jumlah responden pada suatu periode.
    public function jumlahResponden(): int
    {
        return $this->partisipasi()->count();
    }
}
