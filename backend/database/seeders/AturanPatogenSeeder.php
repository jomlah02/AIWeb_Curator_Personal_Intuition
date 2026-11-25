<?php

namespace Database\Seeders;

use App\Models\AturanPatogen;
use App\Models\SumberReferensi;
use Illuminate\Database\Seeder;

class AturanPatogenSeeder extends Seeder
{
    private const KONDISI_LEMBAP = ['basah', 'mengandung_air', 'berminyak', 'berlemak'];

    public function run(): void
    {
        $sumberUsda = SumberReferensi::where('url', SumberReferensiSeeder::URL_USDA_SISA)->firstOrFail()->id;
        $sumberFda = SumberReferensi::where('url', SumberReferensiSeeder::URL_FDA_FOOD_CODE)->firstOrFail()->id;

        foreach (self::KONDISI_LEMBAP as $kondisi) {
            $this->simpan($kondisi, 'ruang', 120, 'Makanan lembap di suhu ruang (zona bahaya 4–60°C) bisa ditumbuhi bakteri patogen setelah 2 jam, atau 1 jam jika suhu sekitar di atas 32°C. Bakteri ini sering tidak mengubah bau, warna, atau tekstur.', $sumberUsda);
            $this->simpan($kondisi, 'dingin', 4320, 'Sisa makanan lembap di kulkas (4°C atau lebih dingin) sebaiknya digunakan dalam 3–4 hari. Sistem memakai batas yang paling hati-hati, yaitu 3 hari.', $sumberUsda);
            $this->simpan($kondisi, 'freezer', null, 'Bakteri patogen tidak tumbuh selama makanan terus beku. Setelah dicairkan di kulkas, gunakan dalam 3–4 hari.', $sumberUsda);
            $this->simpan($kondisi, 'panas', null, 'Bakteri patogen tidak tumbuh selama makanan terus dijaga pada 60°C atau lebih. Jika tidak terus dijaga panas, makanan dihitung seperti berada di suhu ruang.', $sumberUsda);
        }

        foreach (['ruang', 'dingin', 'freezer', 'panas'] as $suhu) {
            $this->simpan('utuh', $suhu, null, 'Buah dan sayur mentah yang masih utuh tidak termasuk makanan yang perlu kendali waktu dan suhu. Setelah dipotong atau dikupas, kondisinya bukan utuh lagi dan batas 2 jam di suhu ruang berlaku.', $sumberFda);
            $this->simpan('kering', $suhu, null, 'Makanan kering atau rendah air tidak termasuk makanan yang perlu kendali waktu dan suhu, karena bakteri patogen sulit tumbuh tanpa air. Batas 2 jam tidak berlaku, tetapi makanan tetap bisa basi atau berjamur seiring waktu.', $sumberFda);
        }
    }

    private function simpan(string $kondisi, string $suhu, ?int $batasMenit, string $teks, int $sumberId): void
    {
        AturanPatogen::updateOrCreate(
            ['kondisi' => $kondisi, 'suhu' => $suhu],
            [
                'batas_menit' => $batasMenit,
                'teks_edukasi' => $teks,
                'sumber_id' => $sumberId,
            ]
        );
    }
}
