<?php

namespace Tests\Feature;

use App\Models\OpsiAtribut;
use App\Models\Stage1Input;
use App\Services\AturanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AturanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    private function cek(string $suhu, int $menit, string $nama, string $kondisi, string $teknik, ?float $suhuAngka = null): array
    {
        $input = new Stage1Input([
            'suhu' => $suhu,
            'waktu_menit' => $menit,
            'suhu_angka' => $suhuAngka,
        ]);

        return app(AturanService::class)->cek($input, $nama, $kondisi, $teknik);
    }

    public function test_nama_makanan_hanya_berisi_jenis_bahan(): void
    {
        $kode = OpsiAtribut::where('jenis', 'nama')->pluck('kode')->all();

        $this->assertContains('kue', $kode);
        $this->assertContains('sayur', $kode);
        $this->assertNotContains('kue_kering', $kode);
        $this->assertNotContains('sayur_mentah', $kode);
    }

    public function test_bahan_mentah_di_kulkas_lebih_ketat_dari_yang_dimasak(): void
    {
        $mentah = $this->cek('dingin', 2000, 'ayam', 'basah', 'tanpa_teknik');
        $this->assertSame('melewati_batas', $mentah['hasil_cek']);
        $this->assertSame(1440, $mentah['batas_menit']);
        $this->assertSame('komponen', $mentah['asal_aturan']);

        $matang = $this->cek('dingin', 2000, 'ayam', 'berminyak', 'goreng');
        $this->assertSame('lolos', $matang['hasil_cek']);
        $this->assertSame(4320, $matang['batas_menit']);
        $this->assertSame('global', $matang['asal_aturan']);
    }

    public function test_kue_kering_tidak_ikut_batas_dua_jam(): void
    {
        $kueKering = $this->cek('ruang', 1440, 'kue', 'kering', 'panggang', 35);
        $this->assertSame('lolos', $kueKering['hasil_cek']);
        $this->assertSame(86400, $kueKering['batas_menit']);

        $kueBasah = $this->cek('ruang', 180, 'kue', 'basah', 'kukus');
        $this->assertSame('melewati_batas', $kueBasah['hasil_cek']);
        $this->assertSame(120, $kueBasah['batas_menit']);
    }

    public function test_roti_di_suhu_ruang_tiga_hari(): void
    {
        $this->assertSame('lolos', $this->cek('ruang', 2880, 'roti', 'kering', 'panggang')['hasil_cek']);
        $this->assertSame('melewati_batas', $this->cek('ruang', 5000, 'roti', 'kering', 'panggang')['hasil_cek']);
    }

    public function test_suhu_sekitar_panas_hanya_memperketat_makanan_mudah_rusak(): void
    {
        $nasi = $this->cek('ruang', 90, 'nasi', 'basah', 'kukus', 35);
        $this->assertSame('melewati_batas', $nasi['hasil_cek']);
        $this->assertSame(60, $nasi['batas_menit']);
    }

    public function test_freezer_dan_panas_tanpa_batas_waktu(): void
    {
        $this->assertSame('tanpa_aturan', $this->cek('freezer', 100000, 'ayam', 'basah', 'rebus')['hasil_cek']);
        $this->assertSame('tanpa_aturan', $this->cek('panas', 300, 'kuah', 'mengandung_air', 'rebus')['hasil_cek']);
    }
}
