<?php

namespace Database\Seeders;

use App\Models\SumberReferensi;
use Illuminate\Database\Seeder;

class SumberReferensiSeeder extends Seeder
{
    public const URL_USDA_SISA = 'https://www.fsis.usda.gov/food-safety/safe-food-handling-and-preparation/food-safety-basics/leftovers-and-food-safety';

    public const URL_TABEL_DINGIN = 'https://www.foodsafety.gov/food-safety-charts/cold-food-storage-charts';

    public const URL_FSS_NASI = 'https://www.foodstandards.gov.scot/consumers/food-safety/at-home/rice';

    public const URL_WHO_LIMA_KUNCI = 'https://www.who.int/publications/i/item/five-keys-to-safer-food---poster';

    public const URL_FOODKEEPER = 'https://www.foodsafety.gov/keep-food-safe/foodkeeper-app';

    public const URL_FDA_FOOD_CODE = 'https://www.fda.gov/food/retail-food-protection/fda-food-code';

    public const URL_NMSU = 'https://pubs.nmsu.edu/_e/E118/';

    public const URL_OSU = 'https://ohioline.osu.edu/factsheet/HYG-5401';

    public function run(): void
    {
        $daftar = [
            [
                'lembaga' => 'USDA Food Safety and Inspection Service',
                'judul' => 'Leftovers and Food Safety',
                'url' => self::URL_USDA_SISA,
                'ringkasan_klaim' => 'Makanan mudah rusak yang berada di suhu ruang lebih dari 2 jam (1 jam bila suhu di atas 90°F atau sekitar 32°C) perlu dibuang. Makanan panas perlu dijaga pada 140°F (sekitar 60°C) atau lebih. Sisa makanan dapat disimpan di kulkas 3–4 hari. Sisa makanan beku tidak memiliki batas waktu, tetapi kelembapan dan rasanya menurun bila disimpan lama.',
            ],
            [
                'lembaga' => 'FoodSafety.gov (U.S. Department of Health and Human Services)',
                'judul' => 'Cold Food Storage Chart',
                'url' => self::URL_TABEL_DINGIN,
                'ringkasan_klaim' => 'Penyimpanan kulkas pada 40°F (4°C) atau lebih dingin: sisa daging atau unggas matang 3–4 hari, sup dan semur 3–4 hari, telur rebus matang 1 minggu. Bahan mentah: ayam 1–2 hari, daging giling (sapi, babi, domba) 1–2 hari, potongan daging utuh sapi, babi, dan domba 3–5 hari, ikan 1–3 hari, cumi 1–3 hari, udang 3–5 hari, putih dan kuning telur mentah 2–4 hari.',
            ],
            [
                'lembaga' => 'FoodSafety.gov (USDA FSIS, Cornell University, Food Marketing Institute)',
                'judul' => 'FoodKeeper App',
                'url' => self::URL_FOODKEEPER,
                'ringkasan_klaim' => 'Lama simpan di suhu ruang: roti buatan rumah 3–5 hari, kue kering lembut 2–3 bulan, kue kering renyah 4–6 bulan. Angka FoodKeeper adalah pedoman, bukan aturan pasti, dan sebagian berkaitan dengan mutu.',
            ],
            [
                'lembaga' => 'Food Standards Scotland',
                'judul' => 'Food storage: Rice',
                'url' => self::URL_FSS_NASI,
                'ringkasan_klaim' => 'Nasi matang perlu didinginkan secepatnya, idealnya dalam 1 jam, lalu disimpan di kulkas dan dimakan dalam 24 jam. Panaskan ulang sampai benar-benar panas dan jangan memanaskan ulang lebih dari sekali.',
            ],
            [
                'lembaga' => 'World Health Organization',
                'judul' => 'Five Keys to Safer Food',
                'url' => self::URL_WHO_LIMA_KUNCI,
                'ringkasan_klaim' => 'Jangan biarkan makanan matang di suhu ruang lebih dari 2 jam. Dinginkan segera makanan matang dan mudah rusak, sebaiknya di bawah 5°C. Jaga makanan matang tetap sangat panas, lebih dari 60°C, sebelum disajikan.',
            ],
            [
                'lembaga' => 'U.S. Food and Drug Administration',
                'judul' => 'FDA Food Code',
                'url' => self::URL_FDA_FOOD_CODE,
                'ringkasan_klaim' => 'Makanan yang perlu kendali waktu dan suhu (TCS) adalah makanan yang mendukung pertumbuhan bakteri patogen. Definisinya menyebut khusus tauge mentah, melon potong, sayur daun potong, dan tomat potong, jadi buah dan sayur mentah yang masih utuh tidak termasuk. Makanan lain dinilai dari pH dan aktivitas air: makanan yang sangat kering (aktivitas air rendah) atau sangat asam tidak termasuk TCS.',
            ],
            [
                'lembaga' => 'New Mexico State University Cooperative Extension Service',
                'judul' => 'Guide E-118: Storing Food Safely (revisi April 2025)',
                'url' => self::URL_NMSU,
                'ringkasan_klaim' => 'Lama simpan di kulkas / suhu ruang: apel 4–6 minggu / 3 minggu, pisang 3 hari / 3 hari, jeruk 1–3 minggu / 10 hari, anggur 7 hari / 1 hari, nanas utuh 5–7 hari / 1–2 hari, beri 3–7 hari di kulkas. Di kulkas: kubis 1–2 minggu, wortel 2–3 minggu, sayur daun 3–5 hari, cabai 1 minggu, paprika 4–14 hari, timun 4–6 hari, labu musim dingin 1–3 bulan, jamur 3–7 hari. Selai dan jeli 6–18 bulan, simpan di kulkas setelah dibuka. Waktu ini adalah pedoman, bukan aturan pasti.',
            ],
            [
                'lembaga' => 'The Ohio State University Extension',
                'judul' => 'HYG-5401: Pantry Food Storage',
                'url' => self::URL_OSU,
                'ringkasan_klaim' => 'Lama simpan di lemari (sekitar 21°C): roti 3 hari, crackers 3 bulan, selai kacang setelah dibuka 2–3 bulan, madu 12 bulan, cokelat susu 6 bulan, bawang segar 2 minggu, kentang 2–4 minggu, ubi jalar 1–2 minggu (jangan dimasukkan kulkas).',
            ],
        ];

        foreach ($daftar as $sumber) {
            SumberReferensi::updateOrCreate(
                ['url' => $sumber['url']],
                [
                    'lembaga' => $sumber['lembaga'],
                    'judul' => $sumber['judul'],
                    'tanggal_akses' => '2026-11-28',
                    'ringkasan_klaim' => $sumber['ringkasan_klaim'],
                    'status_verifikasi' => 'draf',
                ]
            );
        }
    }
}
