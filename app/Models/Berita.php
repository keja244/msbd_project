<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Berita extends Model
{
    use SoftDeletes;

    protected $table = 'berita';
    protected $primaryKey = 'berita_id';

    // Sesuaikan dengan kategori yang ada di BeritaSeeder
    public const KATEGORI = [
        'Prestasi'        => 'Prestasi',
        'Pengumuman'      => 'Pengumuman',
        'Akademik'        => 'Akademik',
        'Ekstrakurikuler' => 'Ekstrakurikuler',
    ];

    protected $fillable = ['user_id', 'judul', 'slug', 'konten', 'kategori', 'status', 'gambar_utama'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    public function scopeTayang(Builder $q): Builder
    {
        return $q->where('status', 'Published');
    }

    public function scopeMingguIni(Builder $q): Builder
    {
        return $q->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
    }

    public function scopeTerbaru(Builder $q): Builder
    {
        return $q->orderByDesc('created_at')->orderByDesc('berita_id');
    }

    // Nama lama dipertahankan supaya view publik tidak perlu diubah
    protected function tanggalTerbit(): Attribute
    {
        return Attribute::get(fn () => $this->created_at);
    }

    protected function isi(): Attribute
    {
        return Attribute::get(fn () => $this->konten);
    }

    protected function gambar(): Attribute
    {
        return Attribute::get(fn () => $this->gambar_utama);
    }

    protected function ringkasan(): Attribute
    {
        return Attribute::get(fn () => Str::limit(
            trim(preg_replace('/\s+/', ' ', strip_tags((string) $this->konten))), 160
        ));
    }

    protected function kategoriLabel(): Attribute
    {
        return Attribute::get(fn () => self::KATEGORI[$this->kategori] ?? (string) $this->kategori);
    }

    protected function gambarUrl(): Attribute
    {
        return Attribute::get(function () {
            $g = $this->gambar_utama;
            if (! $g) {
                return asset('images/slide1.jpeg');
            }
            if (Str::startsWith($g, ['http://', 'https://'])) {
                return $g;
            }
            return asset(Str::startsWith($g, ['images/', 'storage/']) ? $g : 'storage/'.$g);
        });
    }
}
