<?php

namespace Database\Seeders;

use App\Models\AturanKomponen;
use App\Models\SumberReferensi;
use Illuminate\Database\Seeder;

class AturanKomponenSeeder extends Seeder
{
    private const SEMUA_KONDISI = ['kering', 'basah', 'mengandung_air', 'berminyak', 'berlemak'];

    private const SEMUA_TEKNIK = ['tanpa_teknik', 'rebus', 'goreng', 'bakar', 'panggang', 'kukus', 'lainnya'];

    private const KONDISI_LEMBAP = ['basah', 'mengandung_air', 'berminyak', 'berlemak'];

    private const TEKNIK_MATANG = ['rebus', 'goreng', 'bakar', 'panggang', 'kukus', 'lainnya'];

    private const BAHAN_SISA_MATANG = [
        'ayam', 'daging_sapi', 'daging_babi', 'daging_kambing', 'daging_olahan', 'ikan', 'udang', 'cumi', 'kerang',
        'telur', 'tahu', 'tempe', 'mi', 'bihun', 'kentang', 'ubi', 'umbi', 'sayur', 'sayur_daun', 'kubis', 'wortel',
        'labu', 'jamur_konsumsi', 'kuah', 'santan', 'sambal',
    ];

    public function run(): void
    {
        $sumberNasi = SumberReferensi::where('url', SumberReferensiSeeder::URL_FSS_NASI)->firstOrFail()->id;
        $sumberTabel = SumberReferensi::where('url', SumberReferensiSeeder::URL_TABEL_DINGIN)->firstOrFail()->id;
        $sumberFoodKeeper = SumberReferensi::where('url', SumberReferensiSeeder::URL_FOODKEEPER)->firstOrFail()->id;
        $sumberNmsu = SumberReferensi::where('url', SumberReferensiSeeder::URL_NMSU)->firstOrFail()->id;
        $sumberOsu = SumberReferensi::where('url', SumberReferensiSeeder::URL_OSU)->firstOrFail()->id;
        $sumberUsda = SumberReferensi::where('url', SumberReferensiSeeder::URL_USDA_SISA)->firstOrFail()->id;

        $teksSisaMatang = 'Sisa makanan matang di kulkas (4°C atau lebih dingin) sebaiknya habis dalam 3–4 hari. Sistem memakai 3 hari.';
        foreach (self::BAHAN_SISA_MATANG as $nama) {
            foreach (self::KONDISI_LEMBAP as $kondisi) {
                foreach (self::TEKNIK_MATANG as $teknik) {
                    $this->simpan($nama, $kondisi, $teknik, 'dingin', 4320, $teksSisaMatang, $sumberUsda);
                }
            }
        }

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

        $teksRoti = 'Menurut FoodKeeper, roti buatan rumah bisa disimpan di suhu ruang sekitar 3–5 hari. Sistem memakai batas terpendek, yaitu 3 hari, untuk semua roti, dipanggang ulang atau tidak. Roti berisi daging, krim, atau mayones dinilai per isiannya.';
        foreach (self::SEMUA_TEKNIK as $teknik) {
            $this->simpan('roti', 'kering', $teknik, 'ruang', 4320, $teksRoti, $sumberFoodKeeper);
        }

        $buahSayurUtuh = [
            ['apel', 'dingin', 40320, 'Apel utuh bisa disimpan di kulkas 4–6 minggu. Sistem memakai 4 minggu.', $sumberNmsu],
            ['apel', 'ruang', 30240, 'Apel utuh bisa disimpan di suhu ruang sekitar 3 minggu.', $sumberNmsu],
            ['pisang', 'dingin', 4320, 'Pisang bisa disimpan sekitar 3 hari, di kulkas maupun di suhu ruang. Kulitnya menghitam di kulkas, tetapi daging buahnya tetap bisa dimakan.', $sumberNmsu],
            ['pisang', 'ruang', 4320, 'Pisang bisa disimpan sekitar 3 hari di suhu ruang.', $sumberNmsu],
            ['jeruk', 'dingin', 10080, 'Jeruk utuh bisa disimpan di kulkas 1–3 minggu. Sistem memakai 1 minggu.', $sumberNmsu],
            ['jeruk', 'ruang', 14400, 'Jeruk utuh bisa disimpan di suhu ruang sekitar 10 hari.', $sumberNmsu],
            ['anggur', 'dingin', 10080, 'Anggur bisa disimpan di kulkas sekitar 7 hari. Jangan dicuci sebelum disimpan.', $sumberNmsu],
            ['anggur', 'ruang', 1440, 'Anggur hanya bertahan sekitar 1 hari di suhu ruang.', $sumberNmsu],
            ['nanas', 'dingin', 7200, 'Nanas utuh bisa disimpan di kulkas 5–7 hari. Sistem memakai 5 hari.', $sumberNmsu],
            ['nanas', 'ruang', 1440, 'Nanas utuh bisa disimpan di suhu ruang 1–2 hari. Sistem memakai 1 hari.', $sumberNmsu],
            ['beri', 'dingin', 4320, 'Buah beri bisa disimpan di kulkas 3–7 hari. Sistem memakai 3 hari.', $sumberNmsu],
            ['kubis', 'dingin', 10080, 'Kubis utuh bisa disimpan di kulkas 1–2 minggu. Sistem memakai 1 minggu.', $sumberNmsu],
            ['wortel', 'dingin', 20160, 'Wortel bisa disimpan di kulkas 2–3 minggu. Sistem memakai 2 minggu.', $sumberNmsu],
            ['sayur_daun', 'dingin', 4320, 'Sayur daun bisa disimpan di kulkas 3–5 hari. Sistem memakai 3 hari.', $sumberNmsu],
            ['cabai', 'dingin', 10080, 'Cabai segar bisa disimpan di kulkas sekitar 1 minggu, sebaiknya dalam kantong kertas.', $sumberNmsu],
            ['paprika', 'dingin', 5760, 'Paprika bisa disimpan di kulkas 4–14 hari. Sistem memakai 4 hari.', $sumberNmsu],
            ['timun', 'dingin', 5760, 'Timun bisa disimpan di kulkas 4–6 hari. Sistem memakai 4 hari.', $sumberNmsu],
            ['labu', 'dingin', 43200, 'Labu kuning dan labu bertangkai keras lain bisa disimpan 1–3 bulan. Sistem memakai 1 bulan.', $sumberNmsu],
            ['jamur_konsumsi', 'dingin', 4320, 'Jamur pangan bisa disimpan di kulkas 3–7 hari, tidak dicuci dan tidak dalam wadah kedap udara. Sistem memakai 3 hari.', $sumberNmsu],
            ['bawang', 'ruang', 20160, 'Bawang segar bisa disimpan di tempat kering dan tidak terkena matahari sekitar 2 minggu.', $sumberOsu],
            ['kentang', 'ruang', 20160, 'Kentang bisa disimpan di tempat kering dan gelap 2–4 minggu. Sistem memakai 2 minggu.', $sumberOsu],
            ['ubi', 'ruang', 10080, 'Ubi jalar bisa disimpan di suhu ruang 1–2 minggu dan sebaiknya tidak dimasukkan kulkas. Sistem memakai 1 minggu.', $sumberOsu],
        ];

        foreach ($buahSayurUtuh as $aturan) {
            $this->simpan($aturan[0], 'utuh', 'tanpa_teknik', $aturan[1], $aturan[2], $aturan[3], $aturan[4]);
        }

        $bahanKering = [
            ['selai_kacang', 'ruang', 86400, 'Selai kacang yang sudah dibuka bisa disimpan di lemari 2–3 bulan. Sistem memakai 2 bulan.', $sumberOsu],
            ['madu', 'ruang', 525600, 'Madu bisa disimpan di lemari sekitar 12 bulan dengan wadah tertutup rapat.', $sumberOsu],
            ['cokelat', 'ruang', 259200, 'Cokelat susu bisa disimpan di tempat sejuk sekitar 6 bulan.', $sumberOsu],
            ['camilan_kering', 'ruang', 129600, 'Camilan kering seperti crackers bisa disimpan di lemari sekitar 3 bulan dengan kemasan tertutup rapat.', $sumberOsu],
            ['selai_buah', 'dingin', 259200, 'Selai dan jeli bisa disimpan 6–18 bulan. Setelah dibuka, simpan di kulkas. Sistem memakai 6 bulan.', $sumberNmsu],
        ];

        foreach ($bahanKering as $aturan) {
            foreach (self::SEMUA_TEKNIK as $teknik) {
                $this->simpan($aturan[0], 'kering', $teknik, $aturan[1], $aturan[2], $aturan[3], $aturan[4]);
            }
        }
    }

    private function simpan(string $nama, string $kondisi, string $teknik, string $suhu, int $batasMenit, string $teks, int $sumberId): void
    {
        AturanKomponen::updateOrCreate(
            ['nama' => $nama, 'kondisi' => $kondisi, 'teknik' => $teknik, 'suhu' => $suhu],
            [
                'batas_menit' => $batasMenit,
                'teks_edukasi' => $teks,
                'sumber_id' => $sumberId,
            ]
        );
    }
}
