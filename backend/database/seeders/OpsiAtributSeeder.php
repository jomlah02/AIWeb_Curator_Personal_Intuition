<?php

namespace Database\Seeders;

use App\Models\OpsiAtribut;
use Illuminate\Database\Seeder;

class OpsiAtributSeeder extends Seeder
{
    public function run(): void
    {
        $daftar = [
            ['kondisi', 'kering', 'Kering atau rendah air', 'Kadar airnya rendah, hampir tanpa cairan atau kuah. Termasuk olesan dan taburan manis kemasan.', 'kerupuk, roti, kue kering, meses, selai cokelat, madu'],
            ['kondisi', 'basah', 'Basah', 'Lembap dari proses masak, tetapi tidak berkuah.', 'nasi putih, sayur kukus'],
            ['kondisi', 'mengandung_air', 'Berkuah atau berair', 'Ada kuah atau cairan yang terlihat.', 'sup, sayur lodeh, bubur'],
            ['kondisi', 'berminyak', 'Berminyak', 'Mengandung minyak dari proses masak.', 'gorengan, nasi goreng, tumisan'],
            ['kondisi', 'utuh', 'Utuh dan segar', 'Buah atau sayur mentah yang masih utuh, belum dipotong, dikupas, atau dimasak.', 'apel utuh, pisang, kubis utuh, wortel'],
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
            ['nama', 'umbi', 'Umbi lain', 'Singkong, talas, dan umbi lain selain kentang dan ubi.', 'singkong rebus, talas kukus'],
            ['nama', 'kentang', 'Kentang', 'Kentang.', 'kentang utuh, kentang goreng, perkedel'],
            ['nama', 'ubi', 'Ubi', 'Ubi jalar atau ketela rambat.', 'ubi cilembu, ubi ungu'],
            ['nama', 'udang', 'Udang', 'Udang, mentah maupun dimasak.', 'udang goreng, udang balado'],
            ['nama', 'cumi', 'Cumi', 'Cumi atau sotong, mentah maupun dimasak.', 'cumi goreng tepung'],
            ['nama', 'tahu', 'Tahu', 'Tahu.', 'tahu goreng, tahu bacem'],
            ['nama', 'tempe', 'Tempe', 'Tempe.', 'tempe goreng, orek tempe'],
            ['nama', 'sayur', 'Sayur lain', 'Sayuran yang tidak punya kode sendiri, atau campuran beberapa sayur.', 'sayur asem, sayur lodeh, capcay'],
            ['nama', 'sayur_daun', 'Sayur daun', 'Sayuran daun.', 'sawi, bayam, kangkung, selada, pakcoy, daun singkong'],
            ['nama', 'kubis', 'Kubis', 'Kubis atau kol.', 'kol utuh, kol iris'],
            ['nama', 'wortel', 'Wortel', 'Wortel.', 'wortel utuh, sop wortel'],
            ['nama', 'labu', 'Labu', 'Labu kuning atau labu bertangkai keras lain.', 'labu kuning, labu parang'],
            ['nama', 'timun', 'Timun', 'Mentimun.', 'timun utuh, lalapan timun'],
            ['nama', 'tomat', 'Tomat', 'Tomat.', 'tomat utuh, irisan tomat'],
            ['nama', 'cabai', 'Cabai', 'Cabai segar.', 'cabai merah, cabai rawit'],
            ['nama', 'paprika', 'Paprika', 'Paprika.', 'paprika merah, paprika hijau'],
            ['nama', 'bawang', 'Bawang', 'Bawang merah, bawang putih, atau bawang bombay yang kering.', 'bawang merah, bawang bombay'],
            ['nama', 'jamur_konsumsi', 'Jamur pangan', 'Jamur yang memang dimakan, bukan jamur yang tumbuh karena basi.', 'jamur tiram, jamur kancing, jamur kuping'],
            ['nama', 'buah', 'Buah lain', 'Buah yang tidak punya kode sendiri, atau campuran beberapa buah.', 'rujak buah, salak, rambutan'],
            ['nama', 'apel', 'Apel', 'Apel.', 'apel merah, apel hijau'],
            ['nama', 'pir', 'Pir', 'Buah pir.', 'pir hijau, pir yali'],
            ['nama', 'pisang', 'Pisang', 'Pisang segar.', 'pisang ambon, pisang raja'],
            ['nama', 'jeruk', 'Jeruk', 'Jeruk dan buah sitrus lain.', 'jeruk manis, jeruk bali, lemon'],
            ['nama', 'anggur', 'Anggur', 'Buah anggur.', 'anggur hijau, anggur merah'],
            ['nama', 'nanas', 'Nanas', 'Nanas segar.', 'nanas utuh, potongan nanas'],
            ['nama', 'melon', 'Melon', 'Melon dan semangka.', 'semangka, melon, blewah'],
            ['nama', 'beri', 'Beri', 'Buah beri.', 'stroberi, blueberry'],
            ['nama', 'mangga', 'Mangga', 'Mangga.', 'mangga harum manis, mangga muda'],
            ['nama', 'manggis', 'Manggis', 'Manggis.', 'manggis utuh'],
            ['nama', 'selai_buah', 'Selai buah', 'Selai atau jeli buah.', 'selai stroberi, selai nanas, jeli'],
            ['nama', 'selai_kacang', 'Selai kacang', 'Selai kacang tanah.', 'selai kacang'],
            ['nama', 'madu', 'Madu', 'Madu.', 'madu hutan'],
            ['nama', 'cokelat', 'Cokelat', 'Cokelat dan olahan cokelat yang kering.', 'cokelat batang, meses, seres'],
            ['nama', 'camilan_kering', 'Camilan kering', 'Camilan kering dan renyah.', 'kerupuk, keripik, crackers, biskuit asin'],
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
