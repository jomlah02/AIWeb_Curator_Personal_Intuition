<?php

namespace App\Services;

use App\Models\OpsiAtribut;
use App\Models\Stage1Input;
use App\Services\Ai\AiPalsu;
use App\Services\Ai\GeminiClient;
use Illuminate\Support\Facades\Storage;

class AiService
{
    private ValidasiAiService $validasi;

    private GeminiClient $gemini;

    private AiPalsu $palsu;

    public function __construct(ValidasiAiService $validasi, GeminiClient $gemini, AiPalsu $palsu)
    {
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

    public function analisaPertama(Stage1Input $input, ?string $koreksi): ?array
    {
        $opsi = $this->daftarOpsi();
        $this->perpanjangWaktu();

        for ($percobaan = 1; $percobaan <= 2; $percobaan++) {
            $mentah = $this->mintaPertama($input, $koreksi, $opsi);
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

    private function mintaPertama(Stage1Input $input, ?string $koreksi, array $opsi): ?array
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

        return $this->gemini->kirim('pertama', $this->promptPertama($input, $koreksi, $opsi), $gambar, $this->skemaPertama($opsi));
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
        $disk = Storage::disk(config('cupi.foto_disk'));

        if (! $disk->exists($input->jalur_foto)) {
            return null;
        }

        return [
            'mime' => $disk->mimeType($input->jalur_foto),
            'data' => base64_encode($disk->get($input->jalur_foto)),
        ];
    }

    private function perpanjangWaktu(): void
    {
        if ($this->modePalsu()) {
            return;
        }

        set_time_limit((config('ai.timeout') * 2) + 30);
    }

    private function promptPertama(Stage1Input $input, ?string $koreksi, array $opsi): string
    {
        $dataPengguna = [
            'nama_makanan_dari_pengguna' => $input->nama_makanan,
            'lama_disimpan_menit' => $input->waktu_menit,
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
            '2. nama_makanan adalah nama hidangan dalam bahasa Indonesia. Jika pengguna menulis nama makanan, gunakan nama itu sebagai petunjuk utama.',
            '3. Tugas utamamu: tentukan sendiri makanan apa ini, lalu pecah menjadi komponen. Satu komponen adalah satu BAHAN UTAMA yang terlihat, bersama kondisi dan cara masaknya. komponen[].nama berisi bahan utamanya, komponen[].kondisi berisi kondisinya, dan komponen[].teknik berisi cara masaknya.',
            '   Contoh: foto hanya berisi babi panggang, jadi komponennya satu saja: nama=daging_babi, kondisi=berlemak, teknik=panggang. Foto nasi campur berisi nasi, ayam goreng, dan telur rebus, jadi komponennya tiga: (nasi, basah, kukus), (ayam, berminyak, goreng), (telur, basah, rebus). Nastar adalah (kue, kering, panggang). Bumbu tabur atau hiasan kecil tidak dihitung sebagai komponen.',
            '   jenis_makanan dan komponen[].nama hanya boleh memakai kode ini: '.$this->daftarKode($opsi['nama']).'. Bahan yang belum dimasak memakai teknik tanpa_teknik. Jika tidak ada kode yang cocok, pakai lainnya.',
            '3b. komponen hanya berisi bahan yang benar-benar terlihat di foto, atau yang memang bagian dari makanan yang disebut pengguna. Jangan menambahkan nasi, ayam, atau bahan lain yang tidak terlihat dan tidak disebut. Paling banyak '.config('cupi.maks_komponen').' komponen.',
            '4. komponen[].kondisi hanya boleh memakai kode ini: '.$this->daftarKode($opsi['kondisi']),
            '5. komponen[].teknik hanya boleh memakai kode ini: '.$this->daftarKode($opsi['teknik']),
            '6. porsi_orang adalah perkiraan jumlah orang yang bisa makan dari porsi di foto, minimal 1.',
            '7. kondisi_visual menjelaskan singkat apa yang terlihat. tanda_pembusukan_visual=true jika terlihat lendir, perubahan warna yang tidak wajar, atau jamur. jamur_terlihat=true jika ada jamur.',
            '8. ketidaksesuaian_data berisi perbedaan antara foto dan data dari pengguna. Kosongkan jika tidak ada.',
            '9. pertanyaan adalah pertanyaan ADAPTIF, paling banyak 9, tentang penglihatan, penciuman, atau tekstur. Tujuannya melengkapi informasi yang BELUM diketahui dari data pengguna (lama simpan, suhu, tempat, wadah, riwayat sebelum masuk kulkas) dan dari penampakan foto. Aturannya:',
            '   - Jangan menanyakan hal yang sudah jelas dari data pengguna atau sudah terlihat jelas di foto.',
            '   - Utamakan tanda pembusukan yang paling mungkin muncul pada komponen itu dengan riwayat penyimpanan tersebut. Contoh: kuah santan yang lama di suhu ruang perlu dicek bau asam dan kuah berbuih; daging di kulkas perlu dicek lendir di permukaan.',
            '   - Jika tidak ada foto, atau bagian makanan tidak terlihat jelas di foto, tambahkan pertanyaan penglihatan untuk bagian itu.',
            '   - SETIAP komponen wajib punya minimal 1 pertanyaan. komponen_ke adalah indeks komponen mulai dari 0.',
            '   - alasan berisi satu kalimat tentang informasi apa yang dilengkapi oleh pertanyaan itu.',
            '10. Jangan pernah meminta pengguna mencicipi, menjilat, atau memakan makanan.',
            '11. Jika jamur terlihat, jangan membuat pertanyaan penciuman.',
            '12. Untuk penciuman, minta pengguna mencium dari jarak sekitar satu jengkal, bukan menempelkan hidung.',
            '13. Kalimat pertanyaan dan opsi harus netral dan tidak mengarahkan jawaban. Jangan menyebut hasil analisis di dalam pertanyaan.',
            '14. Setiap opsi punya kode pendek (a, b, c) dan sinyal: normal, waspada, atau pembusukan. Pilihan "tidak yakin" ditambahkan oleh sistem, jangan dibuat.',
            '15. bahaya_diukur selalu "pembusukan".',
            '16. Jangan memakai kata "aman", "pasti aman", "pasti basi", atau "pasti layak".',
            '',
            'Data dari pengguna:',
            json_encode($dataPengguna, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        ];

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
            $aturanOlahUlang = '8. ide_olah_ulang berisi paling banyak 3 ide olah ulang. Setiap ide harus memanaskan makanan sampai benar-benar panas.';
        }

        $data = $konteks;
        unset($data['sumber'], $data['sumber_ids'], $data['boleh_olah_ulang']);

        $baris = [
            'Kamu adalah asisten AIWeb-CuPI. Susun ringkasan hasil akhir dari data di bawah. Kamu bukan pendeteksi patogen dan bukan penentu keputusan.',
            'Estimasi dari sistem adalah "'.$konteks['estimasi_backend'].'". saran_estimasi hanya boleh sama atau lebih hati-hati.',
            'Urutan dari paling hati-hati: melewati_batas_waktu_simpan, tidak_disarankan_dimakan, perlu_waspada, tidak_ditemukan_tanda_bahaya.',
            'Kembalikan JSON sesuai skema. Ikuti aturan berikut:',
            '1. ringkasan berisi 2 sampai 3 kalimat.',
            '2. perbandingan_ai_curator membandingkan pengamatan foto dengan jawaban pengguna.',
            '3. ketidaksesuaian berisi perbedaan antara pengamatan foto dan jawaban pengguna. Kosongkan jika tidak ada.',
            '4. informasi_gizi berisi informasi gizi umum tanpa angka pasti. Kosongkan jika tidak yakin.',
            '5. risiko_umum berisi risiko umum dari jenis makanan dan cara simpan ini.',
            '6. perbandingan_penyimpanan membandingkan cara simpan yang sesuai rekomendasi dengan yang tidak.',
            '7. rekomendasi_penyimpanan berisi saran penyimpanan.',
            $aturanOlahUlang,
            '9. sumber_ids hanya boleh memakai id dari daftar sumber di bawah. Jangan membuat sumber baru.',
            '10. Jangan memakai kata "aman", "pasti aman", "pasti basi", atau "pasti layak". Jangan menyatakan makanan bebas patogen.',
            '',
            'Data:',
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            '',
            'Sumber yang boleh dipakai:',
            json_encode($konteks['sumber'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        ];

        return implode("\n", $baris);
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
                        'required' => ['nomor', 'komponen_ke', 'indera', 'instruksi_cek', 'bahaya_diukur', 'opsi'],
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
                'sumber_ids',
            ],
        ];
    }
}
