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

            ['nama', 'nasi', 'Nasi', 'Nasi dari beras. Cara masak dan kondisinya diisi di teknik dan kondisi.', 'nasi putih, nasi goreng, nasi uduk'],
            ['nama', 'mi', 'Mi', 'Mi dari tepung terigu.', 'mi goreng, mi rebus'],
            ['nama', 'bihun', 'Bihun', 'Bihun atau soun.', 'bihun goreng'],
            ['nama', 'bubur', 'Bubur', 'Bubur dari beras atau biji-bijian.', 'bubur ayam, bubur sumsum'],
            ['nama', 'roti', 'Roti', 'Roti dan olahan adonan roti.', 'roti tawar, roti isi'],
            ['nama', 'kue', 'Kue', 'Kue manis atau gurih. Kering atau basah diisi di kondisi.', 'nastar (kering), kue lapis (basah), bolu'],
            ['nama', 'telur', 'Telur', 'Telur dan olahannya.', 'telur rebus, telur dadar'],
            ['nama', 'ikan', 'Ikan', 'Ikan, mentah maupun dimasak.', 'ikan goreng, pepes ikan'],
            ['nama', 'ayam', 'Ayam', 'Daging ayam atau unggas, mentah maupun dimasak.', 'ayam goreng, opor ayam'],
            ['nama', 'daging_sapi', 'Daging sapi', 'Daging sapi atau kerbau, mentah maupun dimasak.', 'rendang, semur daging'],
            ['nama', 'daging_babi', 'Daging babi', 'Daging babi, mentah maupun dimasak.', 'shiobak, samcan, babi kecap, char siu'],
            ['nama', 'daging_kambing', 'Daging kambing', 'Daging kambing atau domba, mentah maupun dimasak.', 'sate kambing, gulai kambing'],
            ['nama', 'daging_olahan', 'Daging olahan', 'Daging yang sudah diolah pabrik atau digiling dan dibentuk.', 'sosis, bakso, nugget, kornet, ham'],
            ['nama', 'kerang', 'Kerang', 'Kerang, kepiting, atau hewan laut bercangkang lain selain udang.', 'kerang hijau, kepiting saus padang'],
            ['nama', 'umbi', 'Umbi', 'Kentang, singkong, ubi, talas, dan umbi lain.', 'kentang goreng, singkong rebus, perkedel'],
            ['nama', 'udang', 'Udang', 'Udang, mentah maupun dimasak.', 'udang goreng, udang balado'],
            ['nama', 'cumi', 'Cumi', 'Cumi atau sotong, mentah maupun dimasak.', 'cumi goreng tepung'],
            ['nama', 'tahu', 'Tahu', 'Tahu.', 'tahu goreng, tahu bacem'],
            ['nama', 'tempe', 'Tempe', 'Tempe.', 'tempe goreng, orek tempe'],
            ['nama', 'sayur', 'Sayur', 'Sayuran. Berkuah, ditumis, atau mentah diisi di kondisi dan teknik.', 'sayur asem, tumis kangkung, lalapan'],
            ['nama', 'buah', 'Buah', 'Buah, utuh maupun dipotong.', 'potongan semangka, rujak buah'],
            ['nama', 'kuah', 'Kuah atau sup', 'Kuah kaldu atau sup.', 'kuah soto, sop ayam'],
            ['nama', 'santan', 'Santan', 'Kuah atau bumbu dari santan.', 'kuah gulai, kuah opor, kari'],
            ['nama', 'sambal', 'Sambal', 'Sambal mentah atau matang.', 'sambal terasi, sambal goreng'],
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
