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

    public function test_aturan_patogen_sama_untuk_kondisi_dan_suhu_yang_sama(): void
    {
        $ayam = $this->cek('ruang', 200, 'ayam', 'berminyak', 'goreng');
        $tempe = $this->cek('ruang', 200, 'tempe', 'berminyak', 'goreng');

        $this->assertSame('melewati_batas', $ayam['cek_patogen']);
        $this->assertSame(120, $ayam['batas_patogen_menit']);
        $this->assertSame($ayam['cek_patogen'], $tempe['cek_patogen']);
        $this->assertSame($ayam['batas_patogen_menit'], $tempe['batas_patogen_menit']);
    }

    public function test_makanan_kering_tidak_punya_batas_patogen(): void
    {
        $roti = $this->cek('ruang', 360, 'roti', 'kering', 'tanpa_teknik');

        $this->assertSame('tanpa_batas', $roti['cek_patogen']);
        $this->assertNull($roti['batas_patogen_menit']);
        $this->assertNotNull($roti['teks_patogen']);
    }

    public function test_roti_di_suhu_ruang_tiga_hari_untuk_semua_teknik(): void
    {
        $this->assertSame('lolos', $this->cek('ruang', 2880, 'roti', 'kering', 'panggang')['hasil_cek']);
        $this->assertSame('lolos', $this->cek('ruang', 360, 'roti', 'kering', 'tanpa_teknik')['hasil_cek']);
        $this->assertSame('melewati_batas', $this->cek('ruang', 5000, 'roti', 'kering', 'tanpa_teknik')['hasil_cek']);
    }

    public function test_bahan_mentah_di_kulkas_punya_aturan_basi_sendiri(): void
    {
        $mentah = $this->cek('dingin', 2000, 'ayam', 'basah', 'tanpa_teknik');
        $this->assertSame('melewati_batas', $mentah['hasil_cek']);
        $this->assertSame(1440, $mentah['batas_menit']);
        $this->assertSame('lolos', $mentah['cek_patogen']);
        $this->assertSame(4320, $mentah['batas_patogen_menit']);

        $matang = $this->cek('dingin', 2000, 'ayam', 'berminyak', 'goreng');
        $this->assertSame('lolos', $matang['hasil_cek']);
        $this->assertSame(4320, $matang['batas_menit']);
        $this->assertSame('lolos', $matang['cek_patogen']);
    }

    public function test_sisa_makanan_matang_di_kulkas_tiga_hari_tanpa_menimpa_aturan_khusus(): void
    {
        $this->assertSame(4320, $this->cek('dingin', 100, 'kuah', 'mengandung_air', 'rebus')['batas_menit']);
        $this->assertSame('melewati_batas', $this->cek('dingin', 5000, 'sayur', 'basah', 'rebus')['hasil_cek']);
        $this->assertSame(1440, $this->cek('dingin', 100, 'nasi', 'basah', 'kukus')['batas_menit']);
        $this->assertSame(10080, $this->cek('dingin', 100, 'telur', 'basah', 'rebus')['batas_menit']);
        $this->assertSame('tanpa_aturan', $this->cek('ruang', 100, 'ayam', 'berminyak', 'goreng')['hasil_cek']);
    }

    public function test_kue_kering_tidak_ikut_batas_dua_jam(): void
    {
        $kueKering = $this->cek('ruang', 1440, 'kue', 'kering', 'panggang', 35);
        $this->assertSame('lolos', $kueKering['hasil_cek']);
        $this->assertSame(86400, $kueKering['batas_menit']);
        $this->assertSame('tanpa_batas', $kueKering['cek_patogen']);

        $kueBasah = $this->cek('ruang', 180, 'kue', 'basah', 'kukus');
        $this->assertSame('tanpa_aturan', $kueBasah['hasil_cek']);
        $this->assertSame('melewati_batas', $kueBasah['cek_patogen']);
    }

    public function test_suhu_sekitar_panas_hanya_memperketat_batas_patogen(): void
    {
        $nasi = $this->cek('ruang', 90, 'nasi', 'basah', 'kukus', 35);
        $this->assertSame('melewati_batas', $nasi['cek_patogen']);
        $this->assertSame(60, $nasi['batas_patogen_menit']);

        $roti = $this->cek('ruang', 2880, 'roti', 'kering', 'panggang', 35);
        $this->assertSame(4320, $roti['batas_menit']);
    }

    public function test_buah_sayur_utuh_tidak_kena_batas_patogen_dan_punya_masa_simpan(): void
    {
        $apel = $this->cek('ruang', 2880, 'apel', 'utuh', 'tanpa_teknik');
        $this->assertSame('tanpa_batas', $apel['cek_patogen']);
        $this->assertSame('lolos', $apel['hasil_cek']);
        $this->assertSame(30240, $apel['batas_menit']);

        $sayurDaun = $this->cek('dingin', 5000, 'sayur_daun', 'utuh', 'tanpa_teknik');
        $this->assertSame('melewati_batas', $sayurDaun['hasil_cek']);

        $melonPotong = $this->cek('ruang', 180, 'melon', 'basah', 'tanpa_teknik');
        $this->assertSame('melewati_batas', $melonPotong['cek_patogen']);
    }

    public function test_olesan_kering_punya_masa_simpan_tanpa_batas_patogen(): void
    {
        $madu = $this->cek('ruang', 10000, 'madu', 'kering', 'tanpa_teknik');
        $this->assertSame('lolos', $madu['hasil_cek']);
        $this->assertSame('tanpa_batas', $madu['cek_patogen']);

        $cokelat = $this->cek('ruang', 360, 'cokelat', 'kering', 'lainnya');
        $this->assertSame('lolos', $cokelat['hasil_cek']);
    }

    public function test_freezer_dan_panas_tanpa_batas_patogen(): void
    {
        $this->assertSame('tanpa_batas', $this->cek('freezer', 100000, 'ayam', 'basah', 'rebus')['cek_patogen']);
        $this->assertSame('tanpa_batas', $this->cek('panas', 300, 'kuah', 'mengandung_air', 'rebus')['cek_patogen']);
        $this->assertSame('tanpa_aturan', $this->cek('freezer', 100000, 'ayam', 'basah', 'rebus')['hasil_cek']);
    }
}
