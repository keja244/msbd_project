<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TargetResponden extends Model
{
    protected $table = 'target_responden';

    protected $primaryKey = 'target_responden_id';

    protected $fillable = [
        'kode',
        'nama',
    ];

    public function pertanyaan(): BelongsToMany
    {
        return $this->belongsToMany(
            Pertanyaan::class,
            'pertanyaan_target_responden',
            'target_responden_id',
            'pertanyaan_id',
            'target_responden_id',
            'pertanyaan_id'
        );
    }
}
