<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KomponenMakanan extends Model
{
    protected $table = 'komponen_makanan';

    protected $fillable = [
        'stage2_id',
        'chat_sesi_id',
        'user_id',
        'nama',
        'kondisi',
        'teknik',
        'hasil_cek',
        'cek_patogen',
    ];

    public function analisa(): BelongsTo
    {
        return $this->belongsTo(Stage2Analisa::class, 'stage2_id');
    }
}
