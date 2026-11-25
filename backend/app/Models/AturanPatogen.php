<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AturanPatogen extends Model
{
    protected $table = 'aturan_patogen';

    protected $fillable = [
        'kondisi',
        'suhu',
        'batas_menit',
        'teks_edukasi',
        'sumber_id',
    ];

    protected function casts(): array
    {
        return [
            'batas_menit' => 'integer',
            'sumber_id' => 'integer',
        ];
    }

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(SumberReferensi::class, 'sumber_id');
    }
}
