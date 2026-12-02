<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stage1Input extends Model
{
    protected $table = 'stage1_input';

    protected $fillable = [
        'chat_sesi_id',
        'user_id',
        'jalur_foto',
        'nama_makanan',
        'waktu_menit',
        'tempat_simpan',
        'suhu',
        'tanggal_spesifik',
        'tempat_detail',
        'suhu_angka',
        'kelembaban_simpan',
        'kelembaban_angka',
        'detail_tambahan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_menit' => 'integer',
            'tanggal_spesifik' => 'date:Y-m-d',
            'suhu_angka' => 'float',
            'kelembaban_angka' => 'float',
        ];
    }

    public function tanggalSpesifikTeks(): ?string
    {
        if ($this->tanggal_spesifik === null) {
            return null;
        }

        return $this->tanggal_spesifik->format('Y-m-d');
    }

    public function rentangWaktu(): ?string
    {
        foreach (config('cupi.pilihan_waktu') as $pilihan) {
            if ($pilihan['menit'] === $this->waktu_menit) {
                return $pilihan['teks'];
            }
        }

        return null;
    }

    public function sesi(): BelongsTo
    {
        return $this->belongsTo(ChatSesi::class, 'chat_sesi_id');
    }
}
