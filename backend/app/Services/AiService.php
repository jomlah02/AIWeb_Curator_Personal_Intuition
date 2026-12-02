<?php

namespace App\Services;

use App\Models\OpsiAtribut;
use App\Models\Stage1Input;
use App\Services\Ai\AiPalsu;
use App\Services\Ai\GeminiClient;

class AiService
{
    private ValidasiAiService $validasi;

    private GeminiClient $gemini;

    private AiPalsu $palsu;

    private FotoService $foto;

    public function __construct(ValidasiAiService $validasi, GeminiClient $gemini, AiPalsu $palsu, FotoService $foto)
    {
        $this->foto = $foto;
        $this->validasi = $validasi;
        $this->gemini = $gemini;
        $this->palsu = $palsu;
    }

    public function modePalsu(): bool
    {
        return config('ai.mode') !== 'real';
    }

    public function sedangSibuk(): bool
    {
        if ($this->modePalsu()) {
            return false;
        }

        return $this->gemini->sibuk;
    }

    public function namaModel(string $slot): string
    {
        if ($this->modePalsu()) {
            return 'ai-palsu';
        }

        if ($this->gemini->modelDipakai !== '') {
            return $this->gemini->modelDipakai;
        }

        return (string) config('ai.'.$slot.'.model');
    }

    public function daftarOpsi(): array
    {
        $hasil = ['nama' => [], 'kondisi' => [], 'teknik' => [], 'suhu' => []];

        foreach (OpsiAtribut::orderBy('id')->get() as $opsi) {
            $hasil[$opsi->jenis][$opsi->kode] = $opsi->label;
        }

        return $hasil;
    }

    public function analisaPertama(Stage1Input $input, ?string $koreksi, ?array $komponenTetap = null): ?array
    {
        $opsi = $this->daftarOpsi();
        $this->perpanjangWaktu();

        for ($percobaan = 1; $percobaan <= 2; $percobaan++) {
            $mentah = $this->mintaPertama($input, $koreksi, $opsi, $komponenTetap);
            $hasil = $this->validasi->validasiPertama($mentah, $opsi);

            if ($hasil !== null) {
                return $hasil;
            }

            if ($this->sedangSibuk()) {
                return null;
            }
        }

        return null;
    }

    public function analisaKedua(array $konteks): ?array
    {
        $this->perpanjangWaktu();

        for ($percobaan = 1; $percobaan <= 2; $percobaan++) {
            $mentah = $this->mintaKedua($konteks);
            $hasil = $this->validasi->validasiKedua($mentah, $konteks['sumber_ids']);

            if ($hasil !== null) {
                return $hasil;
            }

            if ($this->sedangSibuk()) {
                return null;
            }
        }

        return null;
    }

    private function mintaPertama(Stage1Input $input, ?string $koreksi, array $opsi, ?array $komponenTetap): ?array
    {
        if ($this->modePalsu()) {
            return $this->palsu->analisaPertama($input, $koreksi);
        }

        $gambar = null;
        if ($input->jalur_foto !== null) {
            $gambar = $this->bacaFoto($input);
            if ($gambar === null) {
                return null;
            }
        }

        return $this->gemini->kirim('pertama', $this->promptPertama($input, $koreksi, $opsi, $komponenTetap), $gambar, $this->skemaPertama($opsi));
    }

    private function mintaKedua(array $konteks): ?array
    {
        if ($this->modePalsu()) {
            return $this->palsu->analisaKedua($konteks);
        }

        return $this->gemini->kirim('kedua', $this->promptKedua($konteks), null, $this->skemaKedua());
    }

    private function bacaFoto(Stage1Input $input): ?array
    {
        return $this->foto->baca($input->jalur_foto);
    }

    private function perpanjangWaktu(): void
    {
        if ($this->modePalsu()) {
            return;
        }

        set_time_limit((config('ai.timeout') * 4) + 30);
    }

    private function promptPertama(Stage1Input $input, ?string $koreksi, array $opsi, ?array $komponenTetap): string
    {
        $dataPengguna = [
            'nama_makanan_dari_pengguna' => $input->nama_makanan,
            'riwayat_simpan' => $this->teksRiwayat($input),
            'lama_disimpan_menit' => $input->waktu_menit,
            'lama_disimpan_rentang' => $input->rentangWaktu(),
            'tempat_simpan' => $input->tempat_simpan,
            'suhu_simpan' => $input->suhu,
            'tanggal_spesifik' => $input->tanggalSpesifikTeks(),
            'tempat_detail' => $input->tempat_detail,
            'suhu_angka_celsius' => $input->suhu_angka,
            'kelembaban_simpan' => $input->kelembaban_simpan,
            'kelembaban_angka_persen' => $input->kelembaban_angka,
            'detail_tambahan' => $input->detail_tambahan,
        ];

        $aturanFoto = '1. Jika foto bukan makanan atau terlalu buram untuk dinilai, isi bisa_dinilai=false dan tulis saran singkat di "saran".';
        if ($input->jalur_foto === null) {
            $aturanFoto = '1. Pengguna tidak mengirim foto. Kenali makanan hanya dari nama_makanan_dari_pengguna. Isi kondisi_visual dengan "Tidak ada foto, identitas makanan diambil dari nama yang ditulis pengguna.", tanda_pembusukan_visual=false, dan jamur_terlihat=false. Jika nama itu bukan makanan, isi bisa_dinilai=false dan tulis saran singkat di "saran".';
        }

        $baris = [
            'Kamu adalah asisten AIWeb-CuPI yang membantu memperkirakan kondisi makanan dari foto dan data pengguna. Kamu bukan pendeteksi patogen.',
            'Kembalikan JSON sesuai skema. Ikuti aturan berikut:',
            $aturanFoto,
            $this->aturanRentang(),
            '2. nama_makanan adalah nama hidangan dalam bahasa Indonesia. Jika pengguna menulis nama makanan, gunakan nama itu sebagai petunjuk utama.',
            '3. Tugas utamamu: tentukan sendiri makanan apa ini, lalu pecah menjadi komponen. Satu komponen adalah satu BAHAN UTAMA yang terlihat, bersama kondisi dan cara masaknya. komponen[].nama berisi bahan utamanya, komponen[].kondisi berisi kondisinya, dan komponen[].teknik berisi cara masaknya.',
            '   Contoh: foto hanya berisi ayam bakar, jadi komponennya satu saja: nama=ayam, kondisi=berminyak, teknik=bakar. Foto nasi campur berisi nasi, ayam goreng, dan telur rebus, jadi komponennya tiga: (nasi, basah, kukus), (ayam, berminyak, goreng), (telur, basah, rebus). Nastar adalah (kue, kering, panggang). Bumbu tabur atau hiasan kecil tidak dihitung sebagai komponen.',
            '   jenis_makanan dan komponen[].nama hanya boleh memakai kode ini: '.$this->daftarKode($opsi['nama']).'. Bahan yang belum dimasak memakai teknik tanpa_teknik. Jika tidak ada kode yang cocok, pakai lainnya.',
            '3b. komponen hanya berisi bahan yang benar-benar terlihat di foto, atau yang memang bagian dari makanan yang disebut pengguna. Jangan menambahkan nasi, ayam, atau bahan lain yang tidak terlihat dan tidak disebut. Paling banyak '.config('cupi.maks_komponen').' komponen.',
            '4. komponen[].kondisi hanya boleh memakai kode ini: '.$this->daftarKode($opsi['kondisi']).'. Kondisi menggambarkan kadar air. Pakai kering hanya untuk bahan yang benar-benar rendah air, misalnya roti, kerupuk, kue kering, meses, selai cokelat atau selai buah kemasan, dan madu. Makanan lembap atau berkuah tidak boleh diberi kondisi kering. Daging, ayam, ikan, dan telur, baik mentah, matang, maupun beku di freezer, tidak pernah kering. Pakai utuh hanya untuk buah atau sayur mentah yang masih utuh, belum dipotong, dikupas, atau dimasak. Buah atau sayur yang sudah dipotong memakai basah. Tauge tidak pernah utuh.',
            '5. komponen[].teknik hanya boleh memakai kode ini: '.$this->daftarKode($opsi['teknik']),
            '6. porsi_orang adalah perkiraan jumlah orang yang bisa makan dari porsi di foto, minimal 1.',
            '7. kondisi_visual menjelaskan singkat apa yang terlihat. tanda_pembusukan_visual=true jika terlihat lendir, perubahan warna yang tidak wajar, atau jamur. jamur_terlihat=true jika ada jamur.',
            '8. ketidaksesuaian_data berisi perbedaan antara foto dan data dari pengguna. Kosongkan jika tidak ada.',
            '9. pertanyaan adalah pertanyaan ADAPTIF tentang penglihatan, penciuman, atau tekstur, paling banyak 9 untuk semua komponen. ADAPTIF artinya setiap pertanyaan dibuat KHUSUS untuk bahan komponen itu DAN riwayat_simpan-nya, bukan pertanyaan umum yang cocok untuk makanan apa saja. Aturannya:',
            '   - Baca riwayat_simpan dulu: berapa lama, suhu apa, wadah terbuka atau tertutup, dan apa yang terjadi sebelumnya (detail_tambahan). Lalu pikirkan tanda basi yang PALING MUNGKIN muncul pada bahan itu dengan riwayat tersebut, dan tanyakan tanda itu.',
            '   - Panduan tanda basi menurut riwayat:',
            '     suhu ruang beberapa jam: bau asam atau basi, lendir, berair. Kuah atau santan: bau asam, kuah berbuih atau pecah. Nasi: bau asam, berair, lengket berlendir.',
            '     kulkas (dingin) beberapa hari: lendir licin di permukaan daging, ayam, atau ikan, bau amis atau asam, jamur pada roti, kue, atau buah, sayur layu dan berair.',
            '     freezer: kristal es tebal, bagian kering keputihan atau keabuan (freezer burn), bau tengik pada lemak, tanda pernah mencair lalu beku lagi (cairan beku di kemasan, bentuk menggumpal).',
            '     panas (rice cooker atau penghangat) berjam-jam: nasi menguning, pinggiran kering dan keras, bau apek atau asam, kuah mengental dan berkerak.',
            '     wadah terbuka: permukaan mengering atau mengeras, ada semut, lalat, atau serangga, ada kotoran atau debu.',
            '     kelembaban terlalu lembab: jamur berbulu atau bintik, kerupuk atau kue jadi melempem. Terlalu kering: permukaan mengeras dan pecah.',
            '     sebelum masuk kulkas atau freezer sempat lama di suhu ruang: cek tanda basi suhu ruang juga, misalnya bau asam dan lendir.',
            '   - instruksi_cek adalah kalimat perintah lengkap yang diawali kata kerja, misalnya Amati, Perhatikan, Cium, Sentuh, Tekan, atau Aduk. Bukan frasa pendek seperti "permukaan daging".',
            '   - instruksi_cek menyebut nama bahannya (misalnya "permukaan ayam", "kuah santan"), bukan "makanan". Opsi menyebut tanda yang dicek secara spesifik, misalnya "Tidak ada lendir", "Sedikit licin", "Berlendir dan lengket".',
            '   - alasan WAJIB menyebut bagian riwayat_simpan yang membuat pertanyaan itu perlu, misalnya "Ayam 3 hari di kulkas setelah 3 jam di suhu ruang, jadi lendir di permukaan perlu dicek."',
            '   - Jangan menanyakan hal yang sudah jelas dari data pengguna atau sudah terlihat jelas di foto. Jika tidak ada foto, atau bagian makanan tidak terlihat jelas di foto, tambahkan pertanyaan penglihatan untuk bagian itu.',
            '   - Jumlah pertanyaan: jika hanya 1 komponen, buat 3 pertanyaan. Jika 2 sampai 4 komponen, buat 2 pertanyaan untuk setiap komponen. Jika 5 komponen atau lebih, buat 1 pertanyaan untuk setiap komponen. Contoh: 1 komponen = 3 pertanyaan, 3 komponen = 6 pertanyaan, 4 komponen = 8 pertanyaan, 6 komponen = 6 pertanyaan. Hitung ulang jumlahnya sebelum menjawab.',
            '   - Pilih indera yang paling cocok untuk tanda yang dicek. Pertanyaan untuk satu komponen harus memeriksa tanda yang BERBEDA dan memakai minimal 2 indera berbeda. Jangan semua pertanyaan memakai penciuman.',
            '   - SETIAP komponen wajib punya minimal 1 pertanyaan, dan minimal 2 pertanyaan jika komponennya 2 sampai 4. komponen_ke adalah indeks komponen mulai dari 0.',
            '10. Jangan pernah meminta pengguna mencicipi, menjilat, atau memakan makanan.',
            '11. Jika jamur terlihat, jangan membuat pertanyaan penciuman.',
            '12. Untuk penciuman, minta pengguna mencium dari jarak sekitar satu jengkal, bukan menempelkan hidung.',
            '13. Kalimat pertanyaan dan opsi harus netral dan tidak mengarahkan jawaban. Jangan menyebut hasil analisis di dalam pertanyaan.',
            '14. Setiap opsi punya kode pendek (a, b, c) dan sinyal: normal, waspada, atau pembusukan. Pilihan "tidak yakin" ditambahkan oleh sistem, jangan dibuat.',
            '15. bahaya_diukur selalu "pembusukan".',
            '16. Jangan memakai kata "aman", "pasti aman", "pasti basi", atau "pasti layak".',
            '17. tempat_lazim menilai apakah makanan disimpan atau berasal dari tempat yang lazim untuk makanan. Periksa tempat_detail, detail_tambahan, dan foto. Isi tempat_lazim=false jika makanan berada di atau berasal dari got, selokan, tempat sampah, lantai, tanah, toilet, atau tercampur bahan kimia dan kotoran. Meja, lemari, kulkas, freezer, rice cooker, penghangat makanan, dan wadah makanan adalah tempat lazim. Jika tidak ada petunjuk, isi tempat_lazim=true.',
            '18. alasan_tempat berisi satu kalimat alasan penilaian tempat_lazim.',
            '',
            'Data dari pengguna:',
            json_encode($dataPengguna, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        ];

        if ($komponenTetap !== null) {
            $baris[] = '';
            $baris[] = 'PENTING: pengguna sudah memeriksa dan mengonfirmasi komponen berikut. Pakai komponen ini PERSIS dengan urutan, nama, kondisi, dan teknik yang sama. Susun ulang kondisi_visual, ketidaksesuaian_data, dan pertanyaan adaptif supaya sesuai dengan kondisi dan cara masak yang dikonfirmasi ini:';
            $baris[] = json_encode($komponenTetap, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        }

        if ($koreksi !== null) {
            $baris[] = '';
            $baris[] = 'PENTING: pengguna mengoreksi identitas makanan menjadi: "'.$koreksi.'". Hasil analisis sebelumnya salah. Pakai identitas ini sebagai kebenaran, ganti nama_makanan dengan nama ini, dan susun ulang semua komponen sesuai makanan ini. Jangan memakai komponen dari tebakan sebelumnya.';
        }

        return implode("\n", $baris);
    }

    private function promptKedua(array $konteks): string
    {
        $aturanOlahUlang = '8. ide_olah_ulang harus berupa daftar kosong.';
        if ($konteks['boleh_olah_ulang']) {
            $aturanOlahUlang = '8. ide_olah_ulang berisi paling banyak 3 ide olah ulang. Setiap ide harus memanaskan makanan sampai benar-benar panas merata.';
            if ($konteks['risiko_patogen_terlewati']) {
                $aturanOlahUlang = $aturanOlahUlang.' Batas waktu patogen sudah terlewati, jadi jangan menulis bahwa memanaskan ulang menghilangkan semua risiko.';
            }
        }

        $aturanPemanfaatan = '9. saran_pemanfaatan harus berupa daftar kosong.';
        if ($konteks['boleh_pemanfaatan']) {
            $aturanPemanfaatan = '9. saran_pemanfaatan berisi paling banyak 3 cara memanfaatkan makanan ini SELAIN dimakan, supaya tidak menjadi sampah. Pilihan yang boleh: kompos (termasuk Takakura) dan maggot BSF sebagai pengurai sampah. Eco-enzyme hanya untuk kulit atau sisa buah dan sayur segar, bukan makanan matang yang basi. Jangan menyarankan pakan ternak atau hewan peliharaan. Jika maggot BSF disarankan, tulis bahwa maggotnya tidak untuk pakan. Jika tempat.lazim=false, sarankan kompos saja atau dibuang ke tempat sampah organik.';
        }

        $data = $konteks;
        unset($data['sumber'], $data['sumber_ids'], $data['boleh_olah_ulang'], $data['boleh_pemanfaatan']);

        $baris = [
            'Kamu adalah asisten AIWeb-CuPI. Susun ringkasan hasil akhir dari data di bawah. Kamu bukan pendeteksi patogen dan bukan penentu keputusan.',
            'Estimasi menjawab pertanyaan "apakah makanan ini basi atau tidak layak dimakan". Estimasi dari sistem adalah "'.$konteks['estimasi_backend'].'". saran_estimasi hanya boleh sama atau lebih hati-hati.',
            'Urutan dari paling hati-hati: tidak_layak_dimakan, perlu_waspada, tidak_ditemukan_tanda_basi.',
            'Risiko patogen (risiko_patogen_terlewati dan cek_patogen) adalah pengingat terpisah. Jangan memakainya untuk mengubah saran_estimasi, tetapi boleh disebut di ringkasan dan risiko_umum. Saat membahas lama simpan atau sisa waktu, pakai masa simpan (cek_masa_simpan), bukan batas patogen.',
            $this->aturanRentang(),
            'Kembalikan JSON sesuai skema. Ikuti aturan berikut:',
            '1. ringkasan berisi 2 sampai 3 kalimat.',
            '2. perbandingan_ai_curator membandingkan pengamatan foto dengan jawaban pengguna.',
            '3. ketidaksesuaian berisi perbedaan antara pengamatan foto dan jawaban pengguna. Kosongkan jika tidak ada.',
            '4. informasi_gizi berisi informasi gizi umum tanpa angka pasti. Kosongkan jika tidak yakin.',
            '5. risiko_umum berisi risiko umum dari jenis makanan dan cara simpan ini.',
            '6. perbandingan_penyimpanan membandingkan cara simpan yang sesuai rekomendasi dengan yang tidak.',
            '7. rekomendasi_penyimpanan berisi saran penyimpanan.',
            $aturanOlahUlang,
            $aturanPemanfaatan,
            '10. batas_simpan_saran adalah MASA SIMPAN SEBELUM BASI, bukan batas patogen 2 jam. Jika salah satu sumber di daftar memberi lama simpan yang cocok untuk makanan dan cara simpan ini, isi menit dengan total lama simpan sejak dimasak atau dibeli (dalam menit) dan sumber_id dengan id sumber itu. Jika tidak ada sumber yang cocok, isi menit=0 dan sumber_id=0.',
            '11. sumber_ids hanya boleh memakai id dari daftar sumber di bawah. Jangan membuat sumber baru.',
            '12. Jangan memakai kata "aman", "pasti aman", "pasti basi", atau "pasti layak". Jangan menyatakan makanan bebas patogen.',
            '',
            'Data:',
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            '',
            'Sumber yang boleh dipakai:',
            json_encode($konteks['sumber'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        ];

        return implode("\n", $baris);
    }

    private function teksRiwayat(Stage1Input $input): string
    {
        $namaSuhu = [
            'ruang' => 'di suhu ruang',
            'dingin' => 'di kulkas',
            'freezer' => 'di freezer',
            'panas' => 'tetap panas (misalnya rice cooker atau penghangat)',
        ];
        $suhu = $input->suhu;
        if (isset($namaSuhu[$input->suhu])) {
            $suhu = $namaSuhu[$input->suhu];
        }

        $lama = $input->rentangWaktu();
        if ($lama === null) {
            $lama = $this->teksLama((int) $input->waktu_menit);
        }

        $teks = 'Disimpan '.$lama.' '.$suhu.', wadah '.$input->tempat_simpan.'.';

        if (! empty($input->tempat_detail)) {
            $teks = $teks.' Tempat: '.$input->tempat_detail.'.';
        }
        if (! empty($input->kelembaban_simpan)) {
            $teks = $teks.' Kelembaban: '.str_replace('_', ' ', $input->kelembaban_simpan).'.';
        }
        if (! empty($input->detail_tambahan)) {
            $teks = $teks.' '.$input->detail_tambahan;
        }

        return $teks;
    }

    private function aturanRentang(): string
    {
        return 'Jika lama_disimpan_rentang terisi, lama simpan hanya perkiraan rentang dari pengguna. Saat menulis lama simpan, tulis rentangnya, misalnya "telah disimpan selama antara 1 hingga 2 minggu", jangan tulis lama_disimpan_menit sebagai angka pasti. lama_disimpan_menit adalah batas paling lama dari rentang itu dan hanya dipakai untuk menghitung.';
    }

    private function teksLama(int $menit): string
    {
        $hari = intdiv($menit, 1440);
        $jam = intdiv($menit % 1440, 60);
        $sisaMenit = $menit % 60;
        $bagian = [];

        if ($hari > 0) {
            $bagian[] = $hari.' hari';
        }
        if ($jam > 0) {
            $bagian[] = $jam.' jam';
        }
        if ($sisaMenit > 0 || count($bagian) === 0) {
            $bagian[] = $sisaMenit.' menit';
        }

        return implode(' ', $bagian);
    }

    private function daftarKode(array $opsi): string
    {
        $bagian = [];

        foreach ($opsi as $kode => $label) {
            $bagian[] = $kode.' ('.$label.')';
        }

        return implode(', ', $bagian);
    }

    private function skemaPertama(array $opsi): array
    {
        $opsiPertanyaan = [
            'type' => 'OBJECT',
            'properties' => [
                'kode' => ['type' => 'STRING'],
                'teks' => ['type' => 'STRING'],
                'sinyal' => ['type' => 'STRING', 'enum' => ['normal', 'waspada', 'pembusukan']],
            ],
            'required' => ['kode', 'teks', 'sinyal'],
        ];

        return [
            'type' => 'OBJECT',
            'properties' => [
                'bisa_dinilai' => ['type' => 'BOOLEAN'],
                'saran' => ['type' => 'STRING'],
                'nama_makanan' => ['type' => 'STRING'],
                'jenis_makanan' => ['type' => 'STRING', 'enum' => array_keys($opsi['nama'])],
                'porsi_orang' => ['type' => 'INTEGER'],
                'komponen' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'nama' => ['type' => 'STRING', 'enum' => array_keys($opsi['nama'])],
                            'kondisi' => ['type' => 'STRING', 'enum' => array_keys($opsi['kondisi'])],
                            'teknik' => ['type' => 'STRING', 'enum' => array_keys($opsi['teknik'])],
                            'jumlah' => ['type' => 'STRING'],
                        ],
                        'required' => ['nama', 'kondisi', 'teknik'],
                    ],
                ],
                'kondisi_visual' => ['type' => 'STRING'],
                'tanda_pembusukan_visual' => ['type' => 'BOOLEAN'],
                'jamur_terlihat' => ['type' => 'BOOLEAN'],
                'tempat_lazim' => ['type' => 'BOOLEAN'],
                'alasan_tempat' => ['type' => 'STRING'],
                'ketidaksesuaian_data' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                'pertanyaan' => [
                    'type' => 'ARRAY',
                    'items' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'nomor' => ['type' => 'INTEGER'],
                            'komponen_ke' => ['type' => 'INTEGER'],
                            'indera' => ['type' => 'STRING', 'enum' => ValidasiAiService::INDERA],
                            'instruksi_cek' => ['type' => 'STRING'],
                            'bahaya_diukur' => ['type' => 'STRING', 'enum' => ['pembusukan']],
                            'alasan' => ['type' => 'STRING'],
                            'opsi' => ['type' => 'ARRAY', 'items' => $opsiPertanyaan],
                        ],
                        'required' => ['nomor', 'komponen_ke', 'indera', 'instruksi_cek', 'bahaya_diukur', 'alasan', 'opsi'],
                    ],
                ],
            ],
            'required' => [
                'bisa_dinilai',
                'saran',
                'nama_makanan',
                'jenis_makanan',
                'porsi_orang',
                'komponen',
                'kondisi_visual',
                'tanda_pembusukan_visual',
                'jamur_terlihat',
                'tempat_lazim',
                'alasan_tempat',
                'ketidaksesuaian_data',
                'pertanyaan',
            ],
        ];
    }

    private function skemaKedua(): array
    {
        $daftarTeks = ['type' => 'ARRAY', 'items' => ['type' => 'STRING']];

        return [
            'type' => 'OBJECT',
            'properties' => [
                'saran_estimasi' => ['type' => 'STRING', 'enum' => ValidasiAiService::ESTIMASI],
                'ringkasan' => ['type' => 'STRING'],
                'perbandingan_ai_curator' => ['type' => 'STRING'],
                'ketidaksesuaian' => $daftarTeks,
                'informasi_gizi' => ['type' => 'STRING'],
                'risiko_umum' => $daftarTeks,
                'perbandingan_penyimpanan' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'sesuai_rekomendasi' => ['type' => 'STRING'],
                        'tidak_sesuai' => ['type' => 'STRING'],
                    ],
                    'required' => ['sesuai_rekomendasi', 'tidak_sesuai'],
                ],
                'rekomendasi_penyimpanan' => $daftarTeks,
                'ide_olah_ulang' => $daftarTeks,
                'saran_pemanfaatan' => $daftarTeks,
                'batas_simpan_saran' => [
                    'type' => 'OBJECT',
                    'properties' => [
                        'menit' => ['type' => 'INTEGER'],
                        'sumber_id' => ['type' => 'INTEGER'],
                    ],
                    'required' => ['menit', 'sumber_id'],
                ],
                'sumber_ids' => ['type' => 'ARRAY', 'items' => ['type' => 'INTEGER']],
            ],
            'required' => [
                'saran_estimasi',
                'ringkasan',
                'perbandingan_ai_curator',
                'ketidaksesuaian',
                'informasi_gizi',
                'risiko_umum',
                'perbandingan_penyimpanan',
                'rekomendasi_penyimpanan',
                'ide_olah_ulang',
                'saran_pemanfaatan',
                'batas_simpan_saran',
                'sumber_ids',
            ],
        ];
    }
}
