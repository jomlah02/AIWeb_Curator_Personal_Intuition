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
