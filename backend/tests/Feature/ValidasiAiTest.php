<?php

namespace Tests\Feature;

use App\Models\Stage1Input;
use App\Services\Ai\AiPalsu;
use App\Services\AiService;
use App\Services\ValidasiAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidasiAiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function dataPertama(): array
    {
        return (new AiPalsu)->analisaPertama(new Stage1Input, null);
    }

    public function test_respons_palsu_lolos_validasi(): void
    {
        $opsi = app(AiService::class)->daftarOpsi();
        $hasil = app(ValidasiAiService::class)->validasiPertama($this->dataPertama(), $opsi);

        $this->assertNotNull($hasil);
        $this->assertCount(6, $hasil['pertanyaan']);
        $this->assertSame([1, 2, 3, 4, 5, 6], array_column($hasil['pertanyaan'], 'nomor'));
    }

    public function test_komponen_tanpa_pertanyaan_ditolak(): void
    {
        $data = $this->dataPertama();
        $data['komponen'][] = ['nama' => 'telur', 'kondisi' => 'basah', 'teknik' => 'rebus', 'jumlah' => '1 butir'];

        $hasil = app(ValidasiAiService::class)->validasiPertama($data, app(AiService::class)->daftarOpsi());

        $this->assertNull($hasil);
    }

    public function test_pertanyaan_mencicipi_dibuang_dan_tidak_yakin_ditambahkan(): void
    {
        $data = $this->dataPertama();
        $data['pertanyaan'][0]['instruksi_cek'] = 'Cicipi sedikit nasinya.';
        foreach ($data['pertanyaan'] as $i => $item) {
            $data['pertanyaan'][$i]['bahaya_diukur'] = 'lainnya';
        }

        $hasil = app(ValidasiAiService::class)->validasiPertama($data, app(AiService::class)->daftarOpsi());

        $this->assertCount(5, $hasil['pertanyaan']);
        foreach ($hasil['pertanyaan'] as $item) {
            $this->assertSame('pembusukan', $item['bahaya_diukur']);
            $this->assertStringNotContainsStringIgnoringCase('cicip', $item['instruksi_cek']);
            $terakhir = end($item['opsi']);
            $this->assertSame('tidak_yakin', $terakhir['kode']);
        }
    }

    public function test_merasakan_tekstur_dengan_jari_tidak_dibuang(): void
    {
        $data = $this->dataPertama();
        $data['pertanyaan'][0]['instruksi_cek'] = 'Sentuh permukaan ayam dengan jari bersih untuk merasakan teksturnya.';
        $data['pertanyaan'][1]['instruksi_cek'] = 'Rasakan sedikit kuahnya.';
        $data['pertanyaan'][2]['instruksi_cek'] = 'Bagaimana rasanya di lidah?';

        $hasil = app(ValidasiAiService::class)->validasiPertama($data, app(AiService::class)->daftarOpsi());

        $this->assertCount(4, $hasil['pertanyaan']);
        $this->assertStringContainsString('merasakan teksturnya', $hasil['pertanyaan'][0]['instruksi_cek']);
    }

    public function test_pertanyaan_penciuman_dibuang_jika_jamur_terlihat(): void
    {
        $data = $this->dataPertama();
        $data['jamur_terlihat'] = true;

        $hasil = app(ValidasiAiService::class)->validasiPertama($data, app(AiService::class)->daftarOpsi());

        foreach ($hasil['pertanyaan'] as $item) {
            $this->assertNotSame('penciuman', $item['indera']);
        }
    }

    public function test_kode_komponen_di_luar_opsi_ditolak(): void
    {
        $data = $this->dataPertama();
        $data['komponen'][0]['kondisi'] = 'lembek';

        $this->assertNull(app(ValidasiAiService::class)->validasiPertama($data, app(AiService::class)->daftarOpsi()));
    }

    public function test_istilah_terlarang_dibuang_dan_sumber_palsu_ditolak(): void
    {
        $data = (new AiPalsu)->analisaKedua([
            'boleh_olah_ulang' => true,
            'boleh_pemanfaatan' => false,
            'estimasi_backend' => 'perlu_waspada',
            'sumber_ids' => [1, 999],
        ]);
        $data['ringkasan'] = 'Makanan ini aman dimakan. Simpan di kulkas.';
        $data['risiko_umum'] = ['Pasti layak dimakan.', 'Risiko bakteri tetap ada.'];

        $hasil = app(ValidasiAiService::class)->validasiKedua($data, [1, 2]);

        $this->assertSame('Simpan di kulkas.', $hasil['ringkasan']);
        $this->assertSame(['Risiko bakteri tetap ada.'], $hasil['risiko_umum']);
        $this->assertSame([1], $hasil['sumber_ids']);
    }

    public function test_saran_batas_simpan_ditolak_jika_sumbernya_tidak_ada(): void
    {
        $data = (new AiPalsu)->analisaKedua([
            'boleh_olah_ulang' => true,
            'boleh_pemanfaatan' => false,
            'estimasi_backend' => 'perlu_waspada',
            'sumber_ids' => [1, 2],
        ]);

        $data['batas_simpan_saran'] = ['menit' => 4320, 'sumber_id' => 2];
        $this->assertSame(['menit' => 4320, 'sumber_id' => 2], app(ValidasiAiService::class)->validasiKedua($data, [1, 2])['batas_simpan_saran']);

        $data['batas_simpan_saran'] = ['menit' => 4320, 'sumber_id' => 999];
        $this->assertNull(app(ValidasiAiService::class)->validasiKedua($data, [1, 2])['batas_simpan_saran']);

        $data['batas_simpan_saran'] = ['menit' => 0, 'sumber_id' => 0];
        $this->assertNull(app(ValidasiAiService::class)->validasiKedua($data, [1, 2])['batas_simpan_saran']);
    }

    public function test_tempat_lazim_dianggap_benar_jika_tidak_diisi_ai(): void
    {
        $data = $this->dataPertama();
        unset($data['tempat_lazim']);

        $hasil = app(ValidasiAiService::class)->validasiPertama($data, app(AiService::class)->daftarOpsi());
        $this->assertTrue($hasil['tempat_lazim']);

        $data['tempat_lazim'] = false;
        $hasil = app(ValidasiAiService::class)->validasiPertama($data, app(AiService::class)->daftarOpsi());
        $this->assertFalse($hasil['tempat_lazim']);
    }

    public function test_teks_ai_yang_ngelantur_ditolak(): void
    {
        $data = (new AiPalsu)->analisaKedua([
            'boleh_olah_ulang' => true,
            'boleh_pemanfaatan' => false,
            'estimasi_backend' => 'perlu_waspada',
            'sumber_ids' => [1],
        ]);
        $data['ringkasan'] = 'Kopi masih terlihat baik,* [instructional-error: '.str_repeat('error: ', 50);

        $this->assertNull(app(ValidasiAiService::class)->validasiKedua($data, [1]));

        $data['ringkasan'] = 'Kopi masih terlihat baik.';
        $data['risiko_umum'] = ['Risiko bakteri tetap ada.', 'tidak tidak tidak tidak tidak tidak'];
        $data['perbandingan_ai_curator'] = 'Foto sesuai jawaban.</div>';

        $hasil = app(ValidasiAiService::class)->validasiKedua($data, [1]);

        $this->assertSame(['Risiko bakteri tetap ada.'], $hasil['risiko_umum']);
        $this->assertSame('Foto sesuai jawaban.', $hasil['perbandingan_ai_curator']);
    }
}
