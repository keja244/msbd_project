<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Aspek extends Model
{
    protected $table = 'aspek';

    protected $primaryKey = 'aspek_id';

    public $timestamps = false;

    protected $fillable = [
        'nama_aspek',
        'bobot',
        'deskripsi',
        'bersama',
    ];

    protected $casts = [
        'bobot' => 'decimal:2',
        'bersama' => 'boolean',
    ];

    public function pertanyaan(): HasMany
    {
        return $this->hasMany(Pertanyaan::class, 'aspek_id', 'aspek_id');
    }

    public function survei(): BelongsToMany
    {
        return $this->belongsToMany(
            Survei::class,
            'aspek_kategori',
            'aspek_id',
            'survei_id',
            'aspek_id',
            'survei_id'
        )->withPivot(['id', 'kategori_id']);
    }
}
