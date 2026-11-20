<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OpsiAtribut extends Model
{
    protected $table = 'opsi_atribut';

    protected $fillable = [
        'jenis',
        'kode',
        'label',
        'definisi',
        'contoh',
    ];
}
