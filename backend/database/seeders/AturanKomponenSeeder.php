<?php

namespace Database\Seeders;

use App\Models\AturanKomponen;
use App\Models\SumberReferensi;
use Illuminate\Database\Seeder;

class AturanKomponenSeeder extends Seeder
{
    private const SEMUA_KONDISI = ['kering', 'basah', 'mengandung_air', 'berminyak', 'berlemak'];

    private const SEMUA_TEKNIK = ['tanpa_teknik', 'rebus', 'goreng', 'bakar', 'panggang', 'kukus', 'lainnya'];

    public function run(): void
    {
        $sumberNasi = SumberReferensi::where('url', SumberReferensiSeeder::URL_FSS_NASI)->firstOrFail()->id;
        $sumberTabel = SumberReferensi::where('url', SumberReferensiSeeder::URL_TABEL_DINGIN)->firstOrFail()->id;
        $sumberFoodKeeper = SumberReferensi::where('url', SumberReferensiSeeder::URL_FOODKEEPER)->firstOrFail()->id;

        $teksNasi = 'Nasi matang sebaiknya didinginkan secepatnya (idealnya dalam 1 jam), disimpan di kulkas, dan dimakan dalam 24 jam. Panaskan ulang sampai benar-benar panas dan jangan memanaskan ulang lebih dari sekali.';
        foreach (['nasi', 'bubur'] as $nama) {
            foreach (self::SEMUA_KONDISI as $kondisi) {
                foreach (self::SEMUA_TEKNIK as $teknik) {
                    $this->simpan($nama, $kondisi, $teknik, 'dingin', 1440, $teksNasi, $sumberNasi);
                }
            }
        }

        foreach (self::SEMUA_KONDISI as $kondisi) {
            $this->simpan('telur', $kondisi, 'rebus', 'dingin', 10080, 'Telur rebus matang dapat disimpan di kulkas (4°C atau lebih dingin) sampai 1 minggu.', $sumberTabel);
        }

        $mentahDiKulkas = [
            ['ayam', 1440, 'Ayam atau unggas mentah di kulkas sebaiknya dimasak atau dibekukan dalam 1–2 hari.'],
            ['daging_sapi', 1440, 'Daging giling mentah bertahan 1–2 hari di kulkas, potongan utuh 3–5 hari. Sistem memakai batas yang paling hati-hati karena jenis potongannya tidak selalu terlihat.'],
            ['daging_babi', 1440, 'Daging babi giling mentah bertahan 1–2 hari di kulkas, potongan utuh 3–5 hari. Sistem memakai batas yang paling hati-hati karena jenis potongannya tidak selalu terlihat.'],
            ['daging_kambing', 1440, 'Daging kambing atau domba giling mentah bertahan 1–2 hari di kulkas, potongan utuh 3–5 hari. Sistem memakai batas yang paling hati-hati karena jenis potongannya tidak selalu terlihat.'],
            ['ikan', 1440, 'Ikan mentah di kulkas sebaiknya dimasak atau dibekukan dalam 1–3 hari.'],
            ['cumi', 1440, 'Cumi mentah di kulkas sebaiknya dimasak atau dibekukan dalam 1–3 hari.'],
            ['udang', 4320, 'Udang mentah di kulkas sebaiknya dimasak atau dibekukan dalam 3–5 hari.'],
            ['telur', 2880, 'Telur mentah yang sudah dipecah bertahan 2–4 hari di kulkas, telur utuh bercangkang 3–5 minggu. Sistem memakai batas yang paling hati-hati.'],
        ];

        foreach ($mentahDiKulkas as $aturan) {
            foreach (self::SEMUA_KONDISI as $kondisi) {
                $this->simpan($aturan[0], $kondisi, 'tanpa_teknik', 'dingin', $aturan[1], $aturan[2], $sumberTabel);
            }
        }

        $teksKueKering = 'Kue kering yang dipanggang bisa disimpan di wadah tertutup sekitar 2–3 bulan (kue kering renyah sampai 4–6 bulan). Sistem memakai batas terpendek, yaitu 2 bulan. Angka ini lebih banyak berkaitan dengan mutu.';
        foreach (['ruang', 'dingin'] as $suhu) {
            $this->simpan('kue', 'kering', 'panggang', $suhu, 86400, $teksKueKering, $sumberFoodKeeper);
        }

        $this->simpan('roti', 'kering', 'panggang', 'ruang', 4320, 'Roti buatan rumah bisa disimpan di suhu ruang sekitar 3–5 hari. Sistem memakai batas terpendek, yaitu 3 hari. Roti berisi daging atau krim tetap mengikuti batas makanan mudah rusak.', $sumberFoodKeeper);
    }

    private function simpan(string $nama, string $kondisi, string $teknik, string $suhu, int $batasMenit, string $teks, int $sumberId): void
    {
        AturanKomponen::updateOrCreate(
            ['nama' => $nama, 'kondisi' => $kondisi, 'teknik' => $teknik, 'suhu' => $suhu],
            [
                'batas_menit' => $batasMenit,
                'peringatan_patogen' => true,
                'teks_edukasi' => $teks,
                'sumber_id' => $sumberId,
            ]
        );
    }
}
