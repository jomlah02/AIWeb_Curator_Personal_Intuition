<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ChatSesi extends Model
{
    use HasUuids;

    protected $table = 'chat_sesi';

    protected $fillable = [
        'user_id',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function input(): HasOne
    {
        return $this->hasOne(Stage1Input::class, 'chat_sesi_id');
    }

    public function analisa(): HasMany
    {
        return $this->hasMany(Stage2Analisa::class, 'chat_sesi_id');
    }

    public function komponen(): HasMany
    {
        return $this->hasMany(KomponenMakanan::class, 'chat_sesi_id');
    }

    public function jawaban(): HasOne
    {
        return $this->hasOne(Stage3Jawaban::class, 'chat_sesi_id');
    }

    public function hasil(): HasOne
    {
        return $this->hasOne(HasilAkhir::class, 'chat_sesi_id');
    }
}
