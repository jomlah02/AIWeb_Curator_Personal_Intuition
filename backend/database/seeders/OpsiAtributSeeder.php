<?php

namespace Database\Seeders;

use App\Models\OpsiAtribut;
use Illuminate\Database\Seeder;

class OpsiAtributSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['kondisi', 'kering', 'Kering', 'Permukaan kering, hampir tanpa cairan atau kuah.', 'kerupuk, roti, kue kering'],
            ['kondisi', 'basah', 'Basah', 'Lembap dari proses masak, tetapi tidak berkuah.', 'nasi putih, sayur kukus'],
            ['kondisi', 'mengandung_air', 'Berkuah atau berair', 'Ada kuah atau cairan yang terlihat.', 'sup, sayur lodeh, bubur'],
            ['kondisi', 'berminyak', 'Berminyak', 'Mengandung minyak dari proses masak.', 'gorengan, nasi goreng, tumisan'],
            ['kondisi', 'berlemak', 'Berlemak', 'Mengandung lemak dari bahan, misalnya daging berlemak, santan, atau susu.', 'rendang, opor, gulai'],

            ['teknik', 'tanpa_teknik', 'Tanpa dimasak', 'Tidak melalui proses masak atau disajikan apa adanya.', 'buah potong, lalapan'],
            ['teknik', 'rebus', 'Direbus', 'Dimasak di dalam air mendidih.', 'telur rebus, sayur sop'],
            ['teknik', 'goreng', 'Digoreng', 'Dimasak dengan minyak panas.', 'ayam goreng, tempe goreng'],
            ['teknik', 'bakar', 'Dibakar', 'Dimasak di atas api atau bara secara langsung.', 'ikan bakar, sate'],
            ['teknik', 'panggang', 'Dipanggang', 'Dimasak dengan panas kering, misalnya di oven.', 'roti, ayam panggang'],
            ['teknik', 'kukus', 'Dikukus', 'Dimasak dengan uap air panas.', 'nasi, kue basah, pepes'],
            ['teknik', 'lainnya', 'Teknik lain', 'Teknik masak lain atau gabungan beberapa teknik.', 'tumis lalu rebus'],

            ['suhu', 'freezer', 'Freezer', 'Disimpan beku, sekitar -18°C atau lebih dingin.', null],
            ['suhu', 'dingin', 'Kulkas', 'Disimpan di rak pendingin, 4°C atau lebih dingin.', null],
            ['suhu', 'ruang', 'Suhu ruang', 'Disimpan di meja atau lemari tanpa pendingin.', null],
            ['suhu', 'panas', 'Dijaga panas', 'Terus dijaga pada 60°C atau lebih, misalnya di penghangat makanan.', null],

            ['nama', 'nasi', 'Nasi', 'Nasi matang, termasuk nasi putih dan nasi olahan.', 'nasi putih, nasi goreng, nasi uduk'],
            ['nama', 'mi', 'Mi', 'Mi matang dari tepung terigu.', 'mi goreng, mi rebus'],
            ['nama', 'bihun', 'Bihun', 'Bihun atau soun matang.', 'bihun goreng'],
            ['nama', 'bubur', 'Bubur', 'Bubur dari beras atau biji-bijian.', 'bubur ayam, bubur sumsum'],
            ['nama', 'roti', 'Roti', 'Roti dan olahan adonan yang dipanggang.', 'roti tawar, roti isi'],
            ['nama', 'kue_basah', 'Kue basah', 'Kue lembap yang biasanya dikukus atau berisi.', 'kue lapis, klepon, risoles'],
            ['nama', 'kue_kering', 'Kue kering', 'Kue berkadar air rendah.', 'nastar, biskuit'],
            ['nama', 'telur', 'Telur', 'Telur matang dan olahannya.', 'telur rebus, telur dadar'],
            ['nama', 'ikan', 'Ikan', 'Ikan matang.', 'ikan goreng, pepes ikan'],
            ['nama', 'ayam', 'Ayam', 'Daging ayam atau unggas matang.', 'ayam goreng, opor ayam'],
            ['nama', 'daging_sapi', 'Daging sapi', 'Daging sapi atau daging merah matang.', 'rendang, semur daging'],
            ['nama', 'udang', 'Udang', 'Udang matang.', 'udang goreng, udang balado'],
            ['nama', 'cumi', 'Cumi', 'Cumi atau sotong matang.', 'cumi goreng tepung'],
            ['nama', 'tahu', 'Tahu', 'Tahu matang.', 'tahu goreng, tahu bacem'],
            ['nama', 'tempe', 'Tempe', 'Tempe matang.', 'tempe goreng, orek tempe'],
            ['nama', 'sayur_berkuah', 'Sayur berkuah', 'Sayuran yang dimasak dengan kuah.', 'sayur asem, sayur lodeh'],
            ['nama', 'sayur_tumis', 'Sayur tumis', 'Sayuran yang ditumis tanpa banyak kuah.', 'tumis kangkung, capcay'],
            ['nama', 'sayur_mentah', 'Sayur mentah', 'Sayuran yang dimakan tanpa dimasak.', 'lalapan, selada'],
            ['nama', 'buah_potong', 'Buah potong', 'Buah yang sudah dikupas atau dipotong.', 'potongan semangka, rujak buah'],
            ['nama', 'masakan_santan', 'Masakan bersantan', 'Masakan yang memakai santan sebagai kuah atau bumbu.', 'gulai, opor, kari'],
            ['nama', 'sambal', 'Sambal', 'Sambal mentah atau matang.', 'sambal terasi, sambal goreng'],
            ['nama', 'kuah_sup', 'Kuah atau sup', 'Kuah kaldu atau sup.', 'sop ayam, soto'],
            ['nama', 'susu_olahan', 'Olahan susu', 'Makanan atau minuman dari susu.', 'puding susu, yoghurt'],
            ['nama', 'lainnya', 'Lainnya', 'Komponen yang tidak termasuk kategori lain.', null],
        ];

        foreach ($daftar as $opsi) {
            OpsiAtribut::updateOrCreate(
                ['jenis' => $opsi[0], 'kode' => $opsi[1]],
                ['label' => $opsi[2], 'definisi' => $opsi[3], 'contoh' => $opsi[4]]
            );
        }
    }
}
