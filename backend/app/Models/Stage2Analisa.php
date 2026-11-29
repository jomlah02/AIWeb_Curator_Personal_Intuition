<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stage2Analisa extends Model
{
    protected $table = 'stage2_analisa';

    protected $fillable = [
        'chat_sesi_id',
        'user_id',
        'nama_makanan',
        'porsi_orang',
        'json_mentah',
        'nama_model',
        'versi_prompt',
    ];

    protected function casts(): array
    {
        return [
            'porsi_orang' => 'integer',
            'json_mentah' => 'array',
        ];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(ChatSesi::class, 'chat_sesi_id');
    }

    public function komponen(): HasMany
    {
        return $this->hasMany(KomponenMakanan::class, 'stage2_id');
    }
}
