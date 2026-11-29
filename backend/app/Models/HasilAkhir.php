<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HasilAkhir extends Model
{
    protected $table = 'hasil_akhir';

    protected $fillable = [
        'user_id',
        'chat_sesi_id',
        'estimasi_kondisi',
        'json_hasil',
        'dinilai_pada',
        'ingatkan_pada',
    ];

    protected function casts(): array
    {
        return [
            'json_hasil' => 'array',
            'dinilai_pada' => 'datetime',
            'ingatkan_pada' => 'datetime',
        ];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(ChatSesi::class, 'chat_sesi_id');
    }
}
