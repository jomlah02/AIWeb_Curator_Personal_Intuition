<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stage3Jawaban extends Model
{
    protected $table = 'stage3_jawaban';

    protected $fillable = [
        'chat_sesi_id',
        'user_id',
        'json_jawaban',
    ];

    protected function casts(): array
    {
        return [
            'json_jawaban' => 'array',
        ];
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(ChatSesi::class, 'chat_sesi_id');
    }
}
