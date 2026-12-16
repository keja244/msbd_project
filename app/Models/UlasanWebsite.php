<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UlasanWebsite extends Model
{
    protected $table = 'ulasan_website';

    protected $primaryKey = 'ulasan_id';

    protected $fillable = [
        'nama',
        'rating',
        'komentar',
        'ip_hash',
        'status',
    ];

    protected $casts = [
        'rating' => 'integer',
    ];

    public function namaTampil(): string
    {
        $clean = trim((string) $this->nama);

        return $clean !== '' ? $clean : 'Anonim';
    }
}
