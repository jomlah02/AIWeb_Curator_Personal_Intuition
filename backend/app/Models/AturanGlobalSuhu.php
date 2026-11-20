<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AturanGlobalSuhu extends Model
{
    protected $table = 'aturan_global_suhu';

    protected $fillable = [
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
