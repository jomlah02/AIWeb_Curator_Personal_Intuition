<?php

namespace Database\Seeders;

use App\Models\AturanKomponen;
use App\Models\SumberReferensi;
use Illuminate\Database\Seeder;

class AturanKomponenSeeder extends Seeder
{
    public function run(): void
    {
        $sumberNasi = SumberReferensi::where('url', SumberReferensiSeeder::URL_FSS_NASI)->firstOrFail();
        $sumberTabel = SumberReferensi::where('url', SumberReferensiSeeder::URL_TABEL_DINGIN)->firstOrFail();

        $semuaKondisi = ['kering', 'basah', 'mengandung_air', 'berminyak', 'berlemak'];
        $semuaTeknik = ['tanpa_teknik', 'rebus', 'goreng', 'bakar', 'panggang', 'kukus', 'lainnya'];

        $teksNasi = 'Nasi matang sebaiknya didinginkan secepatnya (idealnya dalam 1 jam), disimpan di kulkas, dan dimakan dalam 24 jam. Panaskan ulang sampai benar-benar panas dan jangan memanaskan ulang lebih dari sekali.';

        foreach (['nasi', 'bubur'] as $nama) {
            foreach ($semuaKondisi as $kondisi) {
                foreach ($semuaTeknik as $teknik) {
                    $this->simpan($nama, $kondisi, $teknik, 'dingin', 1440, $teksNasi, $sumberNasi->id);
                }
            }
        }

        $teksTelur = 'Telur rebus matang dapat disimpan di kulkas (4°C atau lebih dingin) sampai 1 minggu.';

        foreach ($semuaKondisi as $kondisi) {
            $this->simpan('telur', $kondisi, 'rebus', 'dingin', 10080, $teksTelur, $sumberTabel->id);
        }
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
