<?php

namespace App\Services;

use App\Models\ChatSesi;
use App\Models\HasilAkhir;
use App\Models\Stage2Analisa;
use App\Models\SumberReferensi;
use Illuminate\Support\Facades\DB;
use Throwable;

class HasilService
{
    public const TINGKAT = [
        'tidak_layak_dimakan' => 1,
        'perlu_waspada' => 2,
        'tidak_ditemukan_tanda_basi' => 3,
    ];

    public const LABEL = [
        'tidak_layak_dimakan' => 'Tidak layak dimakan',
        'perlu_waspada' => 'Perlu waspada',
        'tidak_ditemukan_tanda_basi' => 'Tidak ditemukan tanda basi dari informasi yang diberikan',
    ];

    private AturanService $aturan;

    public function __construct(AturanService $aturan)
    {
        $this->aturan = $aturan;
    }

    public function estimasiBackend(array $hasilCek, array $pertanyaan, array $jawaban, array $analisa): string
    {
        $kandidat = [
            $this->estimasiMasaSimpan($hasilCek),
            $this->estimasiCurator($pertanyaan, $jawaban),
            $this->estimasiFoto($analisa),
            $this->estimasiTempat($analisa),
        ];

        if (count($analisa['ketidaksesuaian_data']) > 0) {
            $kandidat[] = 'perlu_waspada';
        }

        if ($this->adaKetidaksesuaianFotoDanCurator($pertanyaan, $jawaban, $analisa)) {
            $kandidat[] = 'perlu_waspada';
        }

        return $this->palingHatiHati($kandidat);
    }

    public function bolehOlahUlang(string $estimasi): bool
    {
        return $estimasi !== 'tidak_layak_dimakan';
    }

    public function bolehPemanfaatan(string $estimasi): bool
    {
        return $estimasi === 'tidak_layak_dimakan';
    }

    public function bolehDonasi(string $estimasi, int $porsi, array $hasilCek): bool
    {
        if ($estimasi !== 'tidak_ditemukan_tanda_basi') {
            return false;
        }

        if ($this->adaYangMelewati($hasilCek, 'hasil_cek') || $this->adaYangMelewati($hasilCek, 'cek_patogen')) {
            return false;
        }

        return $porsi > 1;
    }

    public function konteksAiKedua(ChatSesi $sesi, Stage2Analisa $analisa, array $hasilCek, array $pertanyaan, array $jawaban): array
    {
        $estimasi = $this->estimasiBackend($hasilCek, $pertanyaan, $jawaban, $analisa->json_mentah);
        $sumber = SumberReferensi::orderBy('id')->get();

        $daftarSumber = [];
        $sumberIds = [];
        foreach ($sumber as $satu) {
            $sumberIds[] = $satu->id;
            $daftarSumber[] = [
                'id' => $satu->id,
                'lembaga' => $satu->lembaga,
                'judul' => $satu->judul,
                'ringkasan_klaim' => $satu->ringkasan_klaim,
            ];
        }

        $komponen = [];
        foreach ($hasilCek as $cek) {
            $komponen[] = [
                'nama' => $cek['nama'],
                'kondisi' => $cek['kondisi'],
                'teknik' => $cek['teknik'],
                'cek_masa_simpan' => $cek['hasil_cek'],
                'batas_masa_simpan_menit' => $cek['batas_menit'],
                'cek_patogen' => $cek['cek_patogen'],
                'batas_patogen_menit' => $cek['batas_patogen_menit'],
            ];
        }

        $input = $sesi->input;

        return [
            'estimasi_backend' => $estimasi,
            'boleh_olah_ulang' => $this->bolehOlahUlang($estimasi),
            'boleh_pemanfaatan' => $this->bolehPemanfaatan($estimasi),
            'risiko_patogen_terlewati' => $this->adaYangMelewati($hasilCek, 'cek_patogen'),
            'nama_makanan' => $analisa->nama_makanan,
            'porsi_orang' => $analisa->porsi_orang,
            'penyimpanan' => [
                'lama_disimpan_menit' => $input->waktu_menit,
                'lama_disimpan_rentang' => $input->rentangWaktu(),
                'tempat_simpan' => $input->tempat_simpan,
                'suhu_simpan' => $input->suhu,
                'tempat_detail' => $input->tempat_detail,
                'detail_tambahan' => $input->detail_tambahan,
            ],
            'tempat' => $this->dataTempat($analisa->json_mentah),
            'pengamatan_foto' => [
                'ada_foto' => $input->jalur_foto !== null,
                'kondisi_visual' => $analisa->json_mentah['kondisi_visual'],
                'tanda_pembusukan_visual' => $analisa->json_mentah['tanda_pembusukan_visual'],
                'jamur_terlihat' => $analisa->json_mentah['jamur_terlihat'],
            ],
            'komponen' => $komponen,
            'jawaban_curator' => $this->jawabanCurator($pertanyaan, $jawaban),
            'sumber' => $daftarSumber,
            'sumber_ids' => $sumberIds,
        ];
    }

    public function simpan(ChatSesi $sesi, Stage2Analisa $analisa, array $hasilCek, array $pertanyaan, array $jawaban, array $konteks, array $aiKedua): HasilAkhir
    {
        $estimasi = $this->palingHatiHati([$konteks['estimasi_backend'], $aiKedua['saran_estimasi']]);
        $input = $sesi->input;

        $ide = [];
        if ($this->bolehOlahUlang($estimasi)) {
            $ide = array_slice($aiKedua['ide_olah_ulang'], 0, config('cupi.maks_ide_olah_ulang'));
        }

        $pemanfaatan = [];
        if ($this->bolehPemanfaatan($estimasi)) {
            $pemanfaatan = array_slice($aiKedua['saran_pemanfaatan'], 0, config('cupi.maks_saran_pemanfaatan'));
        }

        $pengingat = $this->batasPengingat($estimasi, $hasilCek, $input->waktu_menit, $aiKedua['batas_simpan_saran']);

        $ingatkanPada = null;
        if ($pengingat !== null) {
            $ingatkanPada = now()->addMinutes($pengingat['menit']);
        }

        $json = [
            'nama_makanan' => $analisa->nama_makanan,
            'porsi_orang' => $analisa->porsi_orang,
            'estimasi' => ['kode' => $estimasi, 'label' => self::LABEL[$estimasi]],
            'ringkasan_ai' => $aiKedua['ringkasan'],
            'perbandingan' => [
                'ai' => $analisa->json_mentah['kondisi_visual'],
                'curator' => $this->jawabanCurator($pertanyaan, $jawaban),
                'catatan' => $aiKedua['perbandingan_ai_curator'],
            ],
            'ketidaksesuaian' => $this->daftarKetidaksesuaian($pertanyaan, $jawaban, $analisa->json_mentah, $aiKedua),
            'tempat' => $this->dataTempat($analisa->json_mentah),
            'informasi_gizi' => $aiKedua['informasi_gizi'],
            'risiko_umum' => $aiKedua['risiko_umum'],
            'peringatan_patogen' => config('cupi.peringatan_patogen'),
            'risiko_patogen' => $this->risikoPatogen($hasilCek),
            'estimasi_sisa_umur' => $this->sisaUmur($estimasi, $hasilCek, $pengingat),
            'perbandingan_penyimpanan' => [
                'batas' => [
                    ['suhu' => 'ruang', 'batas_menit' => $this->aturan->batasTerketatUntukSuhu($hasilCek, 'ruang')],
                    ['suhu' => 'dingin', 'batas_menit' => $this->aturan->batasTerketatUntukSuhu($hasilCek, 'dingin')],
                ],
                'sesuai_rekomendasi' => $aiKedua['perbandingan_penyimpanan']['sesuai_rekomendasi'],
                'tidak_sesuai' => $aiKedua['perbandingan_penyimpanan']['tidak_sesuai'],
            ],
            'rekomendasi_penyimpanan' => $aiKedua['rekomendasi_penyimpanan'],
            'ide_olah_ulang' => $ide,
            'saran_pemanfaatan' => $pemanfaatan,
            'saran_donasi' => $this->bolehDonasi($estimasi, $analisa->porsi_orang, $hasilCek),
            'komponen' => $this->komponenUntukHasil($hasilCek),
            'sumber' => $this->sumberTerpakai($hasilCek, $aiKedua['sumber_ids']),
            'input' => [
                'waktu_menit' => $input->waktu_menit,
                'suhu' => $input->suhu,
                'tempat_simpan' => $input->tempat_simpan,
            ],
            'disclaimer' => config('cupi.disclaimer'),
        ];

        DB::beginTransaction();
        try {
            $hasil = HasilAkhir::create([
                'user_id' => $sesi->user_id,
                'chat_sesi_id' => $sesi->id,
                'estimasi_kondisi' => $estimasi,
                'json_hasil' => $json,
                'dinilai_pada' => now(),
                'ingatkan_pada' => $ingatkanPada,
            ]);

            $sesi->update(['status' => 'selesai']);

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $hasil;
    }

    public function formatDetail(HasilAkhir $hasil): array
    {
        $data = $hasil->json_hasil;
        $data['id'] = $hasil->id;
        $data['hasil_id'] = $hasil->id;
        $data['sesi_id'] = $hasil->chat_sesi_id;
        $data['dinilai_pada'] = $hasil->dinilai_pada->toIso8601String();
        $data['ingatkan_pada'] = $this->tanggalAtauNull($hasil);
        $data['batas_simpan_pada'] = $this->batasSimpanPada($hasil);

        return $data;
    }

    public function formatDaftar(HasilAkhir $hasil): array
    {
        $json = $hasil->json_hasil;

        $patogenTerlewati = false;
        if (isset($json['risiko_patogen'])) {
            $patogenTerlewati = $json['risiko_patogen']['terlewati'];
        }

        return [
            'id' => $hasil->id,
            'sesi_id' => $hasil->chat_sesi_id,
            'nama_makanan' => $json['nama_makanan'],
            'porsi_orang' => $json['porsi_orang'],
            'estimasi' => $json['estimasi'],
            'patogen_terlewati' => $patogenTerlewati,
            'saran_donasi' => $json['saran_donasi'],
            'estimasi_sisa_umur' => $json['estimasi_sisa_umur'],
            'input' => $json['input'],
            'dinilai_pada' => $hasil->dinilai_pada->toIso8601String(),
            'ingatkan_pada' => $this->tanggalAtauNull($hasil),
            'batas_simpan_pada' => $this->batasSimpanPada($hasil),
        ];
    }

    private function batasSimpanPada(HasilAkhir $hasil): ?string
    {
        $json = $hasil->json_hasil;

        if ($json['estimasi']['kode'] === 'tidak_layak_dimakan') {
            return null;
        }

        $sisa = $json['estimasi_sisa_umur']['menit'];
        if ($sisa !== null && $sisa > 0) {
            return $hasil->dinilai_pada->copy()->addMinutes($sisa)->toIso8601String();
        }

        $terdekat = null;
        foreach ($json['komponen'] as $komponen) {
            if ($komponen['batas_menit'] === null) {
                continue;
            }
            if ($terdekat === null || $komponen['batas_menit'] < $terdekat) {
                $terdekat = $komponen['batas_menit'];
            }
        }

        if ($terdekat === null) {
            return null;
        }

        $waktuMasak = $hasil->dinilai_pada->copy()->subMinutes($json['input']['waktu_menit']);

        return $waktuMasak->addMinutes($terdekat)->toIso8601String();
    }

    private function tanggalAtauNull(HasilAkhir $hasil): ?string
    {
        if ($hasil->ingatkan_pada === null) {
            return null;
        }

        return $hasil->ingatkan_pada->toIso8601String();
    }

    private function adaYangMelewati(array $hasilCek, string $kunci): bool
    {
        foreach ($hasilCek as $cek) {
            if ($cek[$kunci] === 'melewati_batas') {
                return true;
            }
        }

        return false;
    }

    private function estimasiMasaSimpan(array $hasilCek): string
    {
        if ($this->adaYangMelewati($hasilCek, 'hasil_cek')) {
            return 'perlu_waspada';
        }

        return 'tidak_ditemukan_tanda_basi';
    }

    private function estimasiCurator(array $pertanyaan, array $jawaban): string
    {
        if (count($pertanyaan) === 0) {
            return 'perlu_waspada';
        }

        $hasil = 'tidak_ditemukan_tanda_basi';

        foreach ($pertanyaan as $item) {
            $sinyal = $this->sinyalJawaban($item, $jawaban);

            if ($sinyal === 'pembusukan') {
                return 'tidak_layak_dimakan';
            }
            if ($sinyal !== 'normal') {
                $hasil = 'perlu_waspada';
            }
        }

        return $hasil;
    }

    private function estimasiFoto(array $analisa): string
    {
        if ($analisa['tanda_pembusukan_visual'] === true || $analisa['jamur_terlihat'] === true) {
            return 'tidak_layak_dimakan';
        }

        return 'tidak_ditemukan_tanda_basi';
    }

    private function estimasiTempat(array $analisa): string
    {
        if ($this->dataTempat($analisa)['lazim'] === false) {
            return 'tidak_layak_dimakan';
        }

        return 'tidak_ditemukan_tanda_basi';
    }

    private function dataTempat(array $analisa): array
    {
        $lazim = true;
        if (isset($analisa['tempat_lazim']) && $analisa['tempat_lazim'] === false) {
            $lazim = false;
        }

        $alasan = '';
        if (isset($analisa['alasan_tempat'])) {
            $alasan = $analisa['alasan_tempat'];
        }

        return ['lazim' => $lazim, 'alasan' => $alasan];
    }

    private function adaKetidaksesuaianFotoDanCurator(array $pertanyaan, array $jawaban, array $analisa): bool
    {
        if (isset($analisa['ada_foto']) && $analisa['ada_foto'] === false) {
            return false;
        }

        $fotoAdaTanda = $this->estimasiFoto($analisa) === 'tidak_layak_dimakan';
        $curatorAdaTanda = $this->estimasiCurator($pertanyaan, $jawaban) === 'tidak_layak_dimakan';

        return $fotoAdaTanda !== $curatorAdaTanda;
    }

    private function daftarKetidaksesuaian(array $pertanyaan, array $jawaban, array $analisa, array $aiKedua): array
    {
        $daftar = $analisa['ketidaksesuaian_data'];

        if ($this->adaKetidaksesuaianFotoDanCurator($pertanyaan, $jawaban, $analisa)) {
            $fotoAdaTanda = $this->estimasiFoto($analisa) === 'tidak_layak_dimakan';

            if ($fotoAdaTanda) {
                $daftar[] = 'Foto menunjukkan tanda pembusukan, tetapi jawaban curator tidak menemukannya.';
            } else {
                $daftar[] = 'Jawaban curator menemukan tanda pembusukan yang tidak terlihat di foto.';
            }
        }

        foreach ($aiKedua['ketidaksesuaian'] as $teks) {
            $daftar[] = $teks;
        }

        return array_values(array_unique($daftar));
    }

    private function sinyalJawaban(array $pertanyaan, array $jawaban): string
    {
        $kunci = (string) $pertanyaan['nomor'];

        if (! isset($jawaban[$kunci])) {
            return 'tidak_yakin';
        }

        foreach ($pertanyaan['opsi'] as $opsi) {
            if ($opsi['kode'] === $jawaban[$kunci]) {
                return $opsi['sinyal'];
            }
        }

        return 'tidak_yakin';
    }

    private function jawabanCurator(array $pertanyaan, array $jawaban): array
    {
        $hasil = [];

        foreach ($pertanyaan as $item) {
            $kunci = (string) $item['nomor'];
            $teksJawaban = ValidasiAiService::TEKS_TIDAK_YAKIN;

            foreach ($item['opsi'] as $opsi) {
                if (isset($jawaban[$kunci]) && $opsi['kode'] === $jawaban[$kunci]) {
                    $teksJawaban = $opsi['teks'];
                }
            }

            $hasil[] = [
                'nomor' => $item['nomor'],
                'komponen_ke' => $item['komponen_ke'],
                'indera' => $item['indera'],
                'pertanyaan' => $item['instruksi_cek'],
                'jawaban' => $teksJawaban,
            ];
        }

        return $hasil;
    }

    private function risikoPatogen(array $hasilCek): array
    {
        $komponen = [];

        foreach ($hasilCek as $cek) {
            if ($cek['cek_patogen'] !== 'melewati_batas') {
                continue;
            }

            $komponen[] = [
                'nama' => $cek['nama'],
                'kondisi' => $cek['kondisi'],
                'batas_menit' => $cek['batas_patogen_menit'],
                'teks_edukasi' => $cek['teks_patogen'],
            ];
        }

        $teks = null;
        if (count($komponen) > 0) {
            $teks = config('cupi.teks_risiko_patogen');
        }

        return [
            'terlewati' => count($komponen) > 0,
            'teks' => $teks,
            'komponen' => $komponen,
        ];
    }

    private function batasPengingat(string $estimasi, array $hasilCek, int $waktuMenit, ?array $saranAi): ?array
    {
        if ($estimasi === 'tidak_layak_dimakan') {
            return null;
        }

        if ($saranAi !== null && $saranAi['menit'] > $waktuMenit) {
            return ['menit' => $saranAi['menit'] - $waktuMenit, 'asal' => 'ai'];
        }

        $terdekat = null;

        foreach ($hasilCek as $cek) {
            $batas = $cek['batas_menit'];
            if ($batas === null || $batas <= $waktuMenit) {
                continue;
            }

            $sisa = $batas - $waktuMenit;
            if ($terdekat === null || $sisa < $terdekat) {
                $terdekat = $sisa;
            }
        }

        if ($terdekat === null) {
            return null;
        }

        return ['menit' => $terdekat, 'asal' => 'aturan'];
    }

    private function sisaUmur(string $estimasi, array $hasilCek, ?array $pengingat): array
    {
        if ($estimasi === 'tidak_layak_dimakan') {
            return ['menit' => null, 'teks' => 'Ada tanda basi atau tempat simpannya tidak lazim, jadi sisa waktu simpan tidak dihitung.'];
        }

        if ($pengingat !== null) {
            $teks = 'Perkiraan sisa masa simpan sebelum basi, jika cara simpannya tetap sama.';
            if ($pengingat['asal'] === 'ai') {
                $teks = 'Perkiraan sisa waktu menurut saran AI dari sumber referensi, jika cara simpannya tetap sama.';
            }

            return ['menit' => $pengingat['menit'], 'teks' => $teks];
        }

        if ($this->adaYangMelewati($hasilCek, 'hasil_cek')) {
            return ['menit' => 0, 'teks' => 'Masa simpan menurut referensi sudah terlewati.'];
        }

        return ['menit' => null, 'teks' => 'Referensi yang tersedia belum memberi masa simpan untuk bahan dan cara simpan ini.'];
    }

    private function komponenUntukHasil(array $hasilCek): array
    {
        $hasil = [];

        foreach ($hasilCek as $cek) {
            $hasil[] = [
                'nama' => $cek['nama'],
                'kondisi' => $cek['kondisi'],
                'teknik' => $cek['teknik'],
                'hasil_cek' => $cek['hasil_cek'],
                'batas_menit' => $cek['batas_menit'],
                'teks_edukasi' => $cek['teks_edukasi'],
                'cek_patogen' => $cek['cek_patogen'],
                'batas_patogen_menit' => $cek['batas_patogen_menit'],
            ];
        }

        return $hasil;
    }

    private function sumberTerpakai(array $hasilCek, array $sumberIdsAi): array
    {
        $ids = $sumberIdsAi;

        foreach ($hasilCek as $cek) {
            foreach ([$cek['sumber_id'], $cek['sumber_patogen_id']] as $id) {
                if ($id !== null && ! in_array($id, $ids, true)) {
                    $ids[] = $id;
                }
            }
        }

        $hasil = [];

        foreach (SumberReferensi::whereIn('id', $ids)->orderBy('id')->get() as $sumber) {
            $hasil[] = [
                'id' => $sumber->id,
                'lembaga' => $sumber->lembaga,
                'judul' => $sumber->judul,
                'url' => $sumber->url,
                'status_verifikasi' => $sumber->status_verifikasi,
            ];
        }

        return $hasil;
    }

    private function palingHatiHati(array $kandidat): string
    {
        $terpilih = 'tidak_ditemukan_tanda_basi';

        foreach ($kandidat as $kode) {
            if (self::TINGKAT[$kode] < self::TINGKAT[$terpilih]) {
                $terpilih = $kode;
            }
        }

        return $terpilih;
    }
}
