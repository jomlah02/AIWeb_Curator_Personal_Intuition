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
        'melewati_batas_waktu_simpan' => 1,
        'tidak_disarankan_dimakan' => 2,
        'perlu_waspada' => 3,
        'tidak_ditemukan_tanda_bahaya' => 4,
    ];

    public const LABEL = [
        'melewati_batas_waktu_simpan' => 'Melewati batas waktu simpan',
        'tidak_disarankan_dimakan' => 'Tidak disarankan dimakan',
        'perlu_waspada' => 'Perlu waspada',
        'tidak_ditemukan_tanda_bahaya' => 'Tidak ditemukan tanda bahaya dari informasi yang diberikan',
    ];

    private AturanService $aturan;

    public function __construct(AturanService $aturan)
    {
        $this->aturan = $aturan;
    }

    public function estimasiBackend(array $hasilCek, array $pertanyaan, array $jawaban, array $analisa): string
    {
        $kandidat = [
            $this->estimasiAturan($hasilCek),
            $this->estimasiCurator($pertanyaan, $jawaban),
            $this->estimasiFoto($analisa),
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
        return self::TINGKAT[$estimasi] >= self::TINGKAT['perlu_waspada'];
    }

    public function bolehDonasi(string $estimasi, int $porsi): bool
    {
        if ($estimasi !== 'tidak_ditemukan_tanda_bahaya') {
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
                'hasil_cek' => $cek['hasil_cek'],
                'batas_menit' => $cek['batas_menit'],
            ];
        }

        $input = $sesi->input;

        return [
            'estimasi_backend' => $estimasi,
            'boleh_olah_ulang' => $this->bolehOlahUlang($estimasi),
            'nama_makanan' => $analisa->nama_makanan,
            'porsi_orang' => $analisa->porsi_orang,
            'penyimpanan' => [
                'lama_disimpan_menit' => $input->waktu_menit,
                'tempat_simpan' => $input->tempat_simpan,
                'suhu_simpan' => $input->suhu,
                'detail_tambahan' => $input->detail_tambahan,
            ],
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
            'informasi_gizi' => $aiKedua['informasi_gizi'],
            'risiko_umum' => $aiKedua['risiko_umum'],
            'peringatan_patogen' => config('cupi.peringatan_patogen'),
            'estimasi_sisa_umur' => $this->sisaUmur($estimasi, $hasilCek, $input->waktu_menit),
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
            'saran_donasi' => $this->bolehDonasi($estimasi, $analisa->porsi_orang),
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
                'ingatkan_pada' => null,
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

        return $data;
    }

    public function formatDaftar(HasilAkhir $hasil): array
    {
        $json = $hasil->json_hasil;

        return [
            'id' => $hasil->id,
            'sesi_id' => $hasil->chat_sesi_id,
            'nama_makanan' => $json['nama_makanan'],
            'porsi_orang' => $json['porsi_orang'],
            'estimasi' => $json['estimasi'],
            'saran_donasi' => $json['saran_donasi'],
            'estimasi_sisa_umur' => $json['estimasi_sisa_umur'],
            'input' => $json['input'],
            'dinilai_pada' => $hasil->dinilai_pada->toIso8601String(),
            'ingatkan_pada' => $this->tanggalAtauNull($hasil),
        ];
    }

    private function tanggalAtauNull(HasilAkhir $hasil): ?string
    {
        if ($hasil->ingatkan_pada === null) {
            return null;
        }

        return $hasil->ingatkan_pada->toIso8601String();
    }

    private function estimasiAturan(array $hasilCek): string
    {
        $adaTanpaAturan = false;

        foreach ($hasilCek as $cek) {
            if ($cek['hasil_cek'] === 'melewati_batas') {
                return 'melewati_batas_waktu_simpan';
            }
            if ($cek['hasil_cek'] === 'tanpa_aturan') {
                $adaTanpaAturan = true;
            }
        }

        if ($adaTanpaAturan) {
            return 'perlu_waspada';
        }

        return 'tidak_ditemukan_tanda_bahaya';
    }

    private function estimasiCurator(array $pertanyaan, array $jawaban): string
    {
        if (count($pertanyaan) === 0) {
            return 'perlu_waspada';
        }

        $hasil = 'tidak_ditemukan_tanda_bahaya';

        foreach ($pertanyaan as $item) {
            $sinyal = $this->sinyalJawaban($item, $jawaban);

            if ($sinyal === 'pembusukan') {
                return 'tidak_disarankan_dimakan';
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
            return 'tidak_disarankan_dimakan';
        }

        return 'tidak_ditemukan_tanda_bahaya';
    }

    private function adaKetidaksesuaianFotoDanCurator(array $pertanyaan, array $jawaban, array $analisa): bool
    {
        if (isset($analisa['ada_foto']) && $analisa['ada_foto'] === false) {
            return false;
        }

        $fotoAdaTanda = $this->estimasiFoto($analisa) === 'tidak_disarankan_dimakan';
        $curatorAdaTanda = $this->estimasiCurator($pertanyaan, $jawaban) === 'tidak_disarankan_dimakan';

        return $fotoAdaTanda !== $curatorAdaTanda;
    }

    private function daftarKetidaksesuaian(array $pertanyaan, array $jawaban, array $analisa, array $aiKedua): array
    {
        $daftar = $analisa['ketidaksesuaian_data'];

        if ($this->adaKetidaksesuaianFotoDanCurator($pertanyaan, $jawaban, $analisa)) {
            $fotoAdaTanda = $this->estimasiFoto($analisa) === 'tidak_disarankan_dimakan';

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

    private function sisaUmur(string $estimasi, array $hasilCek, int $waktuMenit): array
    {
        if ($estimasi === 'melewati_batas_waktu_simpan') {
            return ['menit' => 0, 'teks' => 'Sudah melewati batas waktu simpan.'];
        }

        if ($estimasi === 'tidak_disarankan_dimakan') {
            return ['menit' => null, 'teks' => 'Ada tanda pembusukan, jadi sisa waktu simpan tidak dihitung.'];
        }

        $terkecil = null;

        foreach ($hasilCek as $cek) {
            if ($cek['batas_menit'] === null) {
                continue;
            }

            $sisa = $cek['batas_menit'] - $waktuMenit;

            if ($terkecil === null || $sisa < $terkecil) {
                $terkecil = $sisa;
            }
        }

        if ($terkecil === null) {
            return ['menit' => null, 'teks' => 'Referensi yang tersedia tidak memberi batas waktu untuk cara simpan ini.'];
        }

        return ['menit' => max(0, $terkecil), 'teks' => 'Perkiraan sisa waktu jika cara penyimpanannya tetap sama.'];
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
            ];
        }

        return $hasil;
    }

    private function sumberTerpakai(array $hasilCek, array $sumberIdsAi): array
    {
        $ids = $sumberIdsAi;

        foreach ($hasilCek as $cek) {
            if ($cek['sumber_id'] !== null && ! in_array($cek['sumber_id'], $ids, true)) {
                $ids[] = $cek['sumber_id'];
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
        $terpilih = 'tidak_ditemukan_tanda_bahaya';

        foreach ($kandidat as $kode) {
            if (self::TINGKAT[$kode] < self::TINGKAT[$terpilih]) {
                $terpilih = $kode;
            }
        }

        return $terpilih;
    }
}
