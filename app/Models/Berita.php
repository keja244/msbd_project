<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Berita extends Model
{
    public const KATEGORI = [
        'prestasi'   => 'Prestasi',
        'kegiatan'   => 'Kegiatan',
        'pengumuman' => 'Pengumuman',
    ];

    protected $fillable = [
        'user_id', 'judul', 'slug', 'kategori', 'ringkasan',
        'isi', 'gambar', 'tanggal_terbit', 'is_published',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terbit' => 'date',
            'is_published'   => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Hanya berita yang sudah terbit DAN tanggalnya sudah tiba. */
    public function scopeTayang(Builder $query): Builder
    {
        return $query->where('is_published', true)
                     ->whereDate('tanggal_terbit', '<=', today());
    }

    /** Berita di minggu berjalan (Senin-Minggu). */
    public function scopeMingguIni(Builder $query): Builder
    {
        return $query->whereDate('tanggal_terbit', '>=', now()->startOfWeek())
                     ->whereDate('tanggal_terbit', '<=', now()->endOfWeek());
    }

    public function scopeTerbaru(Builder $query): Builder
    {
        return $query->orderByDesc('tanggal_terbit')->orderByDesc('id');
    }

    protected function kategoriLabel(): Attribute
    {
        return Attribute::get(
            fn () => self::KATEGORI[$this->kategori] ?? ucfirst((string) $this->kategori)
        );
    }

    protected function gambarUrl(): Attribute
    {
        return Attribute::get(
            fn () => $this->gambar ? asset('storage/'.$this->gambar) : asset('images/slide1.jpeg')
        );
    }
}