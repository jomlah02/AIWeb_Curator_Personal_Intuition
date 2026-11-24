<?php

namespace App\Services\Ai;

use App\Models\Stage1Input;

class AiPalsu
{
    private const KATA_KUNCI = [
        'nasi' => 'nasi',
        'bubur' => 'bubur',
        'mi' => 'mi',
        'mie' => 'mi',
        'bihun' => 'bihun',
        'roti' => 'roti',
        'kue' => 'kue',
        'telur' => 'telur',
        'ikan' => 'ikan',
        'ayam' => 'ayam',
        'bebek' => 'ayam',
        'sapi' => 'daging_sapi',
        'rendang' => 'daging_sapi',
        'babi' => 'daging_babi',
        'shiobak' => 'daging_babi',
        'samcan' => 'daging_babi',
        'kambing' => 'daging_kambing',
        'bakso' => 'daging_olahan',
        'sosis' => 'daging_olahan',
        'nugget' => 'daging_olahan',
        'udang' => 'udang',
        'cumi' => 'cumi',
        'kerang' => 'kerang',
        'kepiting' => 'kerang',
        'tahu' => 'tahu',
        'tempe' => 'tempe',
        'kentang' => 'umbi',
        'singkong' => 'umbi',
        'sayur' => 'sayur',
        'buah' => 'buah',
        'sambal' => 'sambal',
    ];

    public function analisaPertama(Stage1Input $input, ?string $koreksi): ?array
    {
        $namaPengguna = $input->nama_makanan;
        if ($koreksi !== null) {
            $namaPengguna = $koreksi;
        }

        if ($namaPengguna !== null) {
            return $this->dariNama($namaPengguna, $input->jalur_foto !== null);
        }

        $nama = 'Nasi putih dan ayam goreng';

        return [
            'bisa_dinilai' => true,
            'saran' => '',
            'nama_makanan' => $nama,
            'jenis_makanan' => 'nasi',
            'porsi_orang' => 2,
            'komponen' => [
                ['nama' => 'nasi', 'kondisi' => 'basah', 'teknik' => 'kukus', 'jumlah' => 'sekitar 2 centong'],
                ['nama' => 'ayam', 'kondisi' => 'berminyak', 'teknik' => 'goreng', 'jumlah' => '2 potong'],
            ],
            'kondisi_visual' => 'Terlihat nasi putih dan dua potong ayam goreng. Tidak terlihat jamur di foto.',
            'tanda_pembusukan_visual' => false,
            'jamur_terlihat' => false,
            'ketidaksesuaian_data' => [],
            'pertanyaan' => [
                $this->pertanyaan(0, 'penglihatan', 'Lihat permukaan nasi. Bagaimana warnanya?', [
                    ['a', 'Putih atau sesuai warna awal', 'normal'],
                    ['b', 'Ada bercak kuning, hijau, hitam, atau berbulu', 'pembusukan'],
                ]),
                $this->pertanyaan(0, 'penciuman', 'Dekatkan wadah sekitar satu jengkal dari hidung. Bagaimana baunya?', [
                    ['a', 'Seperti nasi biasa', 'normal'],
                    ['b', 'Sedikit berbeda dari biasanya', 'waspada'],
                    ['c', 'Asam atau menyengat', 'pembusukan'],
                ]),
                $this->pertanyaan(0, 'tekstur', 'Sentuh nasi dengan sendok bersih. Bagaimana teksturnya?', [
                    ['a', 'Pulen atau sedikit keras', 'normal'],
                    ['b', 'Berlendir atau lengket seperti benang', 'pembusukan'],
                ]),
                $this->pertanyaan(1, 'penglihatan', 'Lihat permukaan ayam. Bagaimana tampilannya?', [
                    ['a', 'Sesuai tampilan saat dimasak', 'normal'],
                    ['b', 'Ada bercak berbulu atau warna tidak biasa', 'pembusukan'],
                ]),
                $this->pertanyaan(1, 'penciuman', 'Dekatkan ayam sekitar satu jengkal dari hidung. Bagaimana baunya?', [
                    ['a', 'Seperti ayam goreng biasa', 'normal'],
                    ['b', 'Tengik, asam, atau busuk', 'pembusukan'],
                ]),
                $this->pertanyaan(1, 'tekstur', 'Tekan permukaan ayam dengan sendok bersih. Bagaimana permukaannya?', [
                    ['a', 'Kering atau berminyak biasa', 'normal'],
                    ['b', 'Licin atau berlendir', 'pembusukan'],
                ]),
            ],
        ];
    }

    public function analisaKedua(array $konteks): ?array
    {
        $ide = [];
        if ($konteks['boleh_olah_ulang']) {
            $ide = [
                'Panaskan nasi sampai benar-benar panas lalu olah menjadi nasi goreng.',
                'Suwir ayam dan masak ulang sampai mendidih sebagai isian sup.',
                'Campur suwiran ayam dengan sayur tumis dan masak sampai panas merata.',
            ];
        }

        return [
            'saran_estimasi' => $konteks['estimasi_backend'],
            'ringkasan' => 'Analisis menggabungkan foto, data penyimpanan, aturan batas waktu, dan pengamatan curator.',
            'perbandingan_ai_curator' => 'Pengamatan AI dari foto dibandingkan dengan jawaban curator untuk setiap komponen.',
            'ketidaksesuaian' => [],
            'informasi_gizi' => 'Nasi adalah sumber karbohidrat, sedangkan ayam adalah sumber protein. Nilai gizi pastinya tergantung porsi dan cara masak.',
            'risiko_umum' => [
                'Nasi yang lama di suhu ruang berisiko ditumbuhi bakteri yang tidak mengubah bau atau rupa.',
                'Ayam goreng yang disimpan lama dapat menjadi tengik.',
            ],
            'perbandingan_penyimpanan' => [
                'sesuai_rekomendasi' => 'Disimpan di kulkas dalam wadah tertutup paling lambat 2 jam setelah matang.',
                'tidak_sesuai' => 'Dibiarkan terbuka di suhu ruang lebih dari 2 jam.',
            ],
            'rekomendasi_penyimpanan' => [
                'Bagi ke wadah kecil dan dangkal agar cepat dingin.',
                'Masukkan ke kulkas paling lambat 2 jam setelah matang.',
            ],
            'ide_olah_ulang' => $ide,
            'sumber_ids' => $konteks['sumber_ids'],
        ];
    }

    private function dariNama(string $nama, bool $adaFoto): array
    {
        $kodeKomponen = [];
        $namaKecil = strtolower($nama);
        $namaKecil = str_replace([',', '.', ':', '/', '-', '+', '&'], ' ', $namaKecil);
        $kata = explode(' ', $namaKecil);

        foreach ($kata as $satu) {
            if (! isset(self::KATA_KUNCI[$satu])) {
                continue;
            }

            $kode = self::KATA_KUNCI[$satu];
            if (! in_array($kode, $kodeKomponen, true) && count($kodeKomponen) < 3) {
                $kodeKomponen[] = $kode;
            }
        }

        if (count($kodeKomponen) === 0) {
            $kodeKomponen[] = 'lainnya';
        }

        $komponen = [];
        $pertanyaan = [];

        foreach ($kodeKomponen as $indeks => $kode) {
            $komponen[] = ['nama' => $kode, 'kondisi' => 'basah', 'teknik' => 'lainnya', 'jumlah' => '1 porsi'];

            $pertanyaan[] = $this->pertanyaan($indeks, 'penglihatan', 'Lihat permukaan makanan. Bagaimana tampilannya?', [
                ['a', 'Sesuai tampilan saat dimasak', 'normal'],
                ['b', 'Ada bercak berbulu atau warna tidak biasa', 'pembusukan'],
            ]);
            $pertanyaan[] = $this->pertanyaan($indeks, 'penciuman', 'Dekatkan makanan sekitar satu jengkal dari hidung. Bagaimana baunya?', [
                ['a', 'Seperti biasa', 'normal'],
                ['b', 'Sedikit berbeda dari biasanya', 'waspada'],
                ['c', 'Asam, tengik, atau busuk', 'pembusukan'],
            ]);
            $pertanyaan[] = $this->pertanyaan($indeks, 'tekstur', 'Tekan permukaan dengan sendok bersih. Bagaimana permukaannya?', [
                ['a', 'Seperti biasa', 'normal'],
                ['b', 'Licin atau berlendir', 'pembusukan'],
            ]);
        }

        $kondisiVisual = 'Tidak ada foto, identitas makanan diambil dari nama yang ditulis pengguna.';
        if ($adaFoto) {
            $kondisiVisual = 'AI palsu tidak melihat foto. Komponen ditebak dari nama yang ditulis pengguna.';
        }

        return [
            'bisa_dinilai' => true,
            'saran' => '',
            'nama_makanan' => $nama,
            'jenis_makanan' => $kodeKomponen[0],
            'porsi_orang' => 1,
            'komponen' => $komponen,
            'kondisi_visual' => $kondisiVisual,
            'tanda_pembusukan_visual' => false,
            'jamur_terlihat' => false,
            'ketidaksesuaian_data' => [],
            'pertanyaan' => $pertanyaan,
        ];
    }

    private function pertanyaan(int $komponenKe, string $indera, string $instruksi, array $opsi): array
    {
        $daftarOpsi = [];

        foreach ($opsi as $satu) {
            $daftarOpsi[] = ['kode' => $satu[0], 'teks' => $satu[1], 'sinyal' => $satu[2]];
        }

        return [
            'nomor' => 0,
            'komponen_ke' => $komponenKe,
            'indera' => $indera,
            'instruksi_cek' => $instruksi,
            'bahaya_diukur' => 'pembusukan',
            'alasan' => 'Memeriksa tanda pembusukan yang bisa dikenali indera.',
            'opsi' => $daftarOpsi,
        ];
    }
}
