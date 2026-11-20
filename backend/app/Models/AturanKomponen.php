<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AturanKomponen extends Model
{
    protected $table = 'aturan_komponen';

    protected $fillable = [
        'nama',
        'kondisi',
        'teknik',
        'suhu',
        'batas_menit',
        'peringatan_patogen',
        'teks_edukasi',
        'sumber_id',
    ];

    protected function casts(): array
    {
        return [
            'batas_menit' => 'integer',
            'peringatan_patogen' => 'boolean',
            'sumber_id' => 'integer',
        ];
    }

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(SumberReferensi::class, 'sumber_id');
    }
}
