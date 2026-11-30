<?php

namespace App\Services;

class ValidasiAiService
{
    public const INDERA = ['penglihatan', 'penciuman', 'tekstur'];

    public const SINYAL = ['normal', 'waspada', 'pembusukan', 'tidak_yakin'];

    public const ESTIMASI = [
        'tidak_layak_dimakan',
        'perlu_waspada',
        'tidak_ditemukan_tanda_basi',
    ];

    public const TEKS_TIDAK_YAKIN = 'Tidak yakin / tidak bisa dicek';

    private const KATA_MENCICIPI = ['cicip', 'icip', 'jilat', 'telan', 'kunyah', 'gigit', 'lidah', 'makan sedikit', 'coba makan'];

    public function validasiPertama(?array $data, array $opsi): ?array
    {
        if ($data === null) {
            return null;
        }

        if (! isset($data['bisa_dinilai']) || ! is_bool($data['bisa_dinilai'])) {
            return null;
        }

        if ($data['bisa_dinilai'] === false) {
            return [
                'bisa_dinilai' => false,
                'saran' => $this->teksAtauDefault($data, 'saran', 'Foto belum bisa dinilai. Coba lagi beberapa saat lagi.'),
            ];
        }

        $namaMakanan = $this->teks($data, 'nama_makanan');
        if ($namaMakanan === '') {
            return null;
        }

        $jenis = $this->teks($data, 'jenis_makanan');
        if (! array_key_exists($jenis, $opsi['nama'])) {
            $jenis = 'lainnya';
        }

        $komponen = $this->validasiKomponen($data, $opsi);
        if ($komponen === null) {
            return null;
        }

        $jamurTerlihat = $this->boolean($data, 'jamur_terlihat');

        $tempatLazim = true;
        if (isset($data['tempat_lazim']) && $data['tempat_lazim'] === false) {
            $tempatLazim = false;
        }

        $pertanyaan = $this->validasiPertanyaan($data, count($komponen), $jamurTerlihat);
        if (count($pertanyaan) === 0) {
            return null;
        }

        foreach (array_keys($komponen) as $indeks) {
            $punyaPertanyaan = false;
            foreach ($pertanyaan as $item) {
                if ($item['komponen_ke'] === $indeks) {
                    $punyaPertanyaan = true;
                }
            }

            if (! $punyaPertanyaan) {
                return null;
            }
        }

        return [
            'bisa_dinilai' => true,
            'saran' => '',
            'nama_makanan' => mb_substr($namaMakanan, 0, 255),
            'jenis_makanan' => $jenis,
            'porsi_orang' => $this->porsi($data),
            'komponen' => $komponen,
            'kondisi_visual' => $this->teks($data, 'kondisi_visual'),
            'tanda_pembusukan_visual' => $this->boolean($data, 'tanda_pembusukan_visual'),
            'jamur_terlihat' => $jamurTerlihat,
            'tempat_lazim' => $tempatLazim,
            'alasan_tempat' => $this->teks($data, 'alasan_tempat'),
            'ketidaksesuaian_data' => $this->daftarTeks($data, 'ketidaksesuaian_data'),
            'pertanyaan' => $pertanyaan,
        ];
    }

    public function validasiKedua(?array $data, array $sumberIdValid): ?array
    {
        if ($data === null) {
            return null;
        }

        $saran = $this->teks($data, 'saran_estimasi');
        if (! in_array($saran, self::ESTIMASI, true)) {
            return null;
        }

        if (isset($data['ringkasan']) && is_string($data['ringkasan']) && $this->teksRusak($data['ringkasan'])) {
            return null;
        }

        $ringkasan = $this->teks($data, 'ringkasan');
        if ($ringkasan === '') {
            return null;
        }

        $penyimpanan = [];
        if (isset($data['perbandingan_penyimpanan']) && is_array($data['perbandingan_penyimpanan'])) {
            $penyimpanan = $data['perbandingan_penyimpanan'];
        }

        $sumberIds = [];
        if (isset($data['sumber_ids']) && is_array($data['sumber_ids'])) {
            foreach ($data['sumber_ids'] as $id) {
                if (is_int($id) && in_array($id, $sumberIdValid, true) && ! in_array($id, $sumberIds, true)) {
                    $sumberIds[] = $id;
                }
            }
        }

        $gizi = $this->teks($data, 'informasi_gizi');
        if ($gizi === '') {
            $gizi = null;
        }

        return [
            'saran_estimasi' => $saran,
            'ringkasan' => $ringkasan,
            'perbandingan_ai_curator' => $this->teks($data, 'perbandingan_ai_curator'),
            'ketidaksesuaian' => $this->daftarTeks($data, 'ketidaksesuaian'),
            'informasi_gizi' => $gizi,
            'risiko_umum' => $this->daftarTeks($data, 'risiko_umum'),
            'perbandingan_penyimpanan' => [
                'sesuai_rekomendasi' => $this->teks($penyimpanan, 'sesuai_rekomendasi'),
                'tidak_sesuai' => $this->teks($penyimpanan, 'tidak_sesuai'),
            ],
            'rekomendasi_penyimpanan' => $this->daftarTeks($data, 'rekomendasi_penyimpanan'),
            'ide_olah_ulang' => array_slice($this->daftarTeks($data, 'ide_olah_ulang'), 0, config('cupi.maks_ide_olah_ulang')),
            'saran_pemanfaatan' => array_slice($this->daftarTeks($data, 'saran_pemanfaatan'), 0, config('cupi.maks_saran_pemanfaatan')),
            'batas_simpan_saran' => $this->batasSimpanSaran($data, $sumberIdValid),
            'sumber_ids' => $sumberIds,
        ];
    }

    private function batasSimpanSaran(array $data, array $sumberIdValid): ?array
    {
        if (! isset($data['batas_simpan_saran']) || ! is_array($data['batas_simpan_saran'])) {
            return null;
        }

        $saran = $data['batas_simpan_saran'];

        if (! isset($saran['menit']) || ! is_int($saran['menit']) || $saran['menit'] <= 0) {
            return null;
        }

        if (! isset($saran['sumber_id']) || ! in_array($saran['sumber_id'], $sumberIdValid, true)) {
            return null;
        }

        return ['menit' => $saran['menit'], 'sumber_id' => $saran['sumber_id']];
    }

    public function bersihkanTeks(string $teks): string
    {
        $kalimat = preg_split('/(?<=[.!?])\s+/u', trim(strip_tags($teks)));
        $sisa = [];

        foreach ($kalimat as $satu) {
            if ($this->mengandungIstilahTerlarang($satu)) {
                continue;
            }
            if ($this->teksRusak($satu)) {
                continue;
            }
            $sisa[] = $satu;
        }

        return trim(implode(' ', $sisa));
    }

    public function teksRusak(string $teks): bool
    {
        if (mb_strlen($teks) > config('cupi.maks_panjang_kalimat')) {
            return true;
        }

        if (preg_match('/\berror\b/iu', $teks) === 1) {
            return true;
        }

        if (preg_match('/<\/?[a-z][^>]*>/iu', $teks) === 1) {
            return true;
        }

        return preg_match('/\b(\w+)\b(\W+\1\b){4,}/iu', $teks) === 1;
    }

    public function mengandungIstilahTerlarang(string $teks): bool
    {
        if (preg_match('/\baman\b/iu', $teks) === 1) {
            return true;
        }

        return preg_match('/\bpasti\s+(aman|basi|layak)\b/iu', $teks) === 1;
    }

    private function validasiKomponen(array $data, array $opsi): ?array
    {
        if (! isset($data['komponen']) || ! is_array($data['komponen'])) {
            return null;
        }

        $jumlah = count($data['komponen']);
        if ($jumlah === 0 || $jumlah > config('cupi.maks_komponen')) {
            return null;
        }

        $hasil = [];

        foreach ($data['komponen'] as $item) {
            if (! is_array($item)) {
                return null;
            }

            $nama = $this->teks($item, 'nama');
            $kondisi = $this->teks($item, 'kondisi');
            $teknik = $this->teks($item, 'teknik');

            if (! array_key_exists($nama, $opsi['nama'])) {
                return null;
            }
            if (! array_key_exists($kondisi, $opsi['kondisi'])) {
                return null;
            }
            if (! array_key_exists($teknik, $opsi['teknik'])) {
                return null;
            }

            $hasil[] = [
                'nama' => $nama,
                'kondisi' => $kondisi,
                'teknik' => $teknik,
                'jumlah' => $this->teks($item, 'jumlah'),
            ];
        }

        return $hasil;
    }

    private function validasiPertanyaan(array $data, int $jumlahKomponen, bool $jamurTerlihat): array
    {
        if (! isset($data['pertanyaan']) || ! is_array($data['pertanyaan'])) {
            return [];
        }

        $hasil = [];

        foreach ($data['pertanyaan'] as $item) {
            if (count($hasil) >= config('cupi.maks_pertanyaan')) {
                break;
            }

            if (! is_array($item)) {
                continue;
            }

            $pertanyaan = $this->validasiSatuPertanyaan($item, $jumlahKomponen, $jamurTerlihat);
            if ($pertanyaan === null) {
                continue;
            }

            $pertanyaan['nomor'] = count($hasil) + 1;
            $hasil[] = $pertanyaan;
        }

        return $hasil;
    }

    private function validasiSatuPertanyaan(array $item, int $jumlahKomponen, bool $jamurTerlihat): ?array
    {
        if (! isset($item['komponen_ke']) || ! is_int($item['komponen_ke'])) {
            return null;
        }
        if ($item['komponen_ke'] < 0 || $item['komponen_ke'] >= $jumlahKomponen) {
            return null;
        }

        $indera = $this->teks($item, 'indera');
        if (! in_array($indera, self::INDERA, true)) {
            return null;
        }
        if ($jamurTerlihat && $indera === 'penciuman') {
            return null;
        }

        $instruksi = $this->teks($item, 'instruksi_cek');
        if ($instruksi === '' || $this->menyuruhMencicipi($instruksi)) {
            return null;
        }

        $opsi = $this->validasiOpsi($item);
        if ($opsi === null) {
            return null;
        }

        return [
            'nomor' => 0,
            'komponen_ke' => $item['komponen_ke'],
            'indera' => $indera,
            'instruksi_cek' => $instruksi,
            'bahaya_diukur' => 'pembusukan',
            'alasan' => $this->teks($item, 'alasan'),
            'opsi' => $opsi,
        ];
    }

    private function validasiOpsi(array $item): ?array
    {
        if (! isset($item['opsi']) || ! is_array($item['opsi'])) {
            return null;
        }

        $hasil = [];
        $kodeTerpakai = [];

        foreach ($item['opsi'] as $opsi) {
            if (! is_array($opsi)) {
                continue;
            }

            $kode = $this->teks($opsi, 'kode');
            $teks = $this->teks($opsi, 'teks');
            $sinyal = $this->teks($opsi, 'sinyal');

            if ($kode === '' || $kode === 'tidak_yakin' || $teks === '') {
                continue;
            }
            if (preg_match('/^[a-z0-9_]{1,20}$/', $kode) !== 1) {
                continue;
            }
            if (in_array($kode, $kodeTerpakai, true)) {
                continue;
            }
            if (! in_array($sinyal, self::SINYAL, true) || $sinyal === 'tidak_yakin') {
                continue;
            }
            if ($this->menyuruhMencicipi($teks)) {
                continue;
            }

            $kodeTerpakai[] = $kode;
            $hasil[] = ['kode' => $kode, 'teks' => $teks, 'sinyal' => $sinyal];
        }

        if (count($hasil) < 2) {
            return null;
        }

        $hasil[] = ['kode' => 'tidak_yakin', 'teks' => self::TEKS_TIDAK_YAKIN, 'sinyal' => 'tidak_yakin'];

        return $hasil;
    }

    private function menyuruhMencicipi(string $teks): bool
    {
        $kecil = mb_strtolower($teks);

        foreach (self::KATA_MENCICIPI as $kata) {
            if (str_contains($kecil, $kata)) {
                return true;
            }
        }

        return preg_match('/(^|\s)(rasakan|rasanya)\b/u', $kecil) === 1;
    }

    private function teks(array $data, string $kunci): string
    {
        if (! isset($data[$kunci]) || ! is_string($data[$kunci])) {
            return '';
        }

        return $this->bersihkanTeks($data[$kunci]);
    }

    private function teksAtauDefault(array $data, string $kunci, string $default): string
    {
        $teks = $this->teks($data, $kunci);
        if ($teks === '') {
            return $default;
        }

        return $teks;
    }

    private function daftarTeks(array $data, string $kunci): array
    {
        if (! isset($data[$kunci]) || ! is_array($data[$kunci])) {
            return [];
        }

        $hasil = [];

        foreach ($data[$kunci] as $item) {
            if (! is_string($item)) {
                continue;
            }

            $bersih = $this->bersihkanTeks($item);
            if ($bersih === '') {
                continue;
            }

            $hasil[] = $bersih;
        }

        return $hasil;
    }

    private function boolean(array $data, string $kunci): bool
    {
        if (! isset($data[$kunci])) {
            return false;
        }

        return $data[$kunci] === true;
    }

    private function porsi(array $data): int
    {
        if (! isset($data['porsi_orang']) || ! is_int($data['porsi_orang'])) {
            return 1;
        }

        if ($data['porsi_orang'] < 1) {
            return 1;
        }

        return min($data['porsi_orang'], 100);
    }
}
