<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SumberReferensi extends Model
{
    protected $table = 'sumber_referensi';

    protected $fillable = [
        'lembaga',
        'judul',
        'url',
        'tanggal_akses',
        'ringkasan_klaim',
        'status_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_akses' => 'date:Y-m-d',
        ];
    }
}
