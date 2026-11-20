<?php

namespace Database\Seeders;

use App\Models\AturanGlobalSuhu;
use App\Models\SumberReferensi;
use Illuminate\Database\Seeder;

class AturanGlobalSuhuSeeder extends Seeder
{
    public function run(): void
    {
        $sumberUsda = SumberReferensi::where('url', SumberReferensiSeeder::URL_USDA_SISA)->firstOrFail();

        $daftar = [
            [
                'suhu' => 'ruang',
                'batas_menit' => 120,
                'teks_edukasi' => 'Makanan mudah rusak sebaiknya tidak berada di suhu ruang lebih dari 2 jam. Jika suhu sekitar di atas 32°C, batasnya 1 jam.',
            ],
            [
                'suhu' => 'dingin',
                'batas_menit' => 4320,
                'teks_edukasi' => 'Sisa makanan matang di kulkas (4°C atau lebih dingin) sebaiknya digunakan dalam 3–4 hari. Sistem memakai batas yang paling hati-hati, yaitu 3 hari.',
            ],
            [
                'suhu' => 'freezer',
                'batas_menit' => null,
                'teks_edukasi' => 'Referensi tidak memberi batas waktu untuk makanan yang terus beku, tetapi kelembapan dan rasanya menurun bila disimpan lama. Setelah dicairkan di kulkas, gunakan dalam 3–4 hari.',
            ],
            [
                'suhu' => 'panas',
                'batas_menit' => null,
                'teks_edukasi' => 'Makanan panas perlu terus dijaga pada 60°C atau lebih. Jika tidak terus dijaga panas, makanan dihitung seperti berada di suhu ruang.',
            ],
        ];

        foreach ($daftar as $aturan) {
            AturanGlobalSuhu::updateOrCreate(
                ['suhu' => $aturan['suhu']],
                [
                    'batas_menit' => $aturan['batas_menit'],
                    'teks_edukasi' => $aturan['teks_edukasi'],
                    'sumber_id' => $sumberUsda->id,
                ]
            );
        }
    }
}
