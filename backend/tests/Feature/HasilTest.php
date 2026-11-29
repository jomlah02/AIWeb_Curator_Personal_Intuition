<?php

namespace Tests\Feature;

use App\Models\HasilAkhir;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HasilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Storage::fake('local');
    }

    private function buatHasil(string $token): int
    {
        [$sesiId, $pertanyaan] = $this->sampaiPertanyaan($token);

        $respon = $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', [
            'jawaban' => $this->jawabanDenganKode($pertanyaan, 'a'),
        ]);
        $respon->assertOk();

        return $respon->json('data.hasil_id');
    }

    public function test_daftar_dan_detail_hasil(): void
    {
        [$user, $token] = $this->buatPengguna();
        $hasilId = $this->buatHasil($token);

        $this->denganToken($token)->getJson('/api/hasil')
            ->assertOk()
            ->assertJsonCount(1, 'data.hasil')
            ->assertJsonPath('data.hasil.0.id', $hasilId)
            ->assertJsonPath('data.hasil.0.estimasi.kode', 'tidak_ditemukan_tanda_basi')
            ->assertJsonPath('data.hasil.0.patogen_terlewati', false);

        $this->denganToken($token)->getJson('/api/hasil/'.$hasilId)
            ->assertOk()
            ->assertJsonPath('data.id', $hasilId);
    }

    public function test_daftar_hasil_kosong(): void
    {
        [$user, $token] = $this->buatPengguna();

        $this->denganToken($token)->getJson('/api/hasil')
            ->assertOk()
            ->assertJsonCount(0, 'data.hasil');
    }

    public function test_pengguna_tidak_bisa_mengakses_hasil_orang_lain(): void
    {
        [$pemilik, $tokenPemilik] = $this->buatPengguna('pemilik@contoh.test');
        [$lain, $tokenLain] = $this->buatPengguna('lain@contoh.test');
        $hasilId = $this->buatHasil($tokenPemilik);

        $this->denganToken($tokenLain)->getJson('/api/hasil/'.$hasilId)->assertStatus(404);
        $this->denganToken($tokenLain)->patchJson('/api/hasil/'.$hasilId.'/pengingat', ['ingatkan_pada' => null])->assertStatus(404);
        $this->denganToken($tokenLain)->deleteJson('/api/hasil/'.$hasilId)->assertStatus(404);
        $this->denganToken($tokenLain)->getJson('/api/hasil')->assertJsonCount(0, 'data.hasil');

        $this->assertSame(1, HasilAkhir::count());
    }

    public function test_pengingat_hanya_menerima_waktu_mendatang_atau_null(): void
    {
        [$user, $token] = $this->buatPengguna();
        $hasilId = $this->buatHasil($token);

        $this->denganToken($token)->patchJson('/api/hasil/'.$hasilId.'/pengingat', [
            'ingatkan_pada' => now()->subHour()->toIso8601String(),
        ])->assertStatus(422)->assertJsonPath('pesan', 'Waktu pengingat harus di masa mendatang.');

        $this->denganToken($token)->patchJson('/api/hasil/'.$hasilId.'/pengingat', [])->assertStatus(422);

        $masaDepan = now()->addDay()->startOfMinute();

        $this->denganToken($token)->patchJson('/api/hasil/'.$hasilId.'/pengingat', [
            'ingatkan_pada' => $masaDepan->toIso8601String(),
        ])->assertOk();

        $this->assertTrue(HasilAkhir::find($hasilId)->ingatkan_pada->equalTo($masaDepan));

        $this->denganToken($token)->patchJson('/api/hasil/'.$hasilId.'/pengingat', [
            'ingatkan_pada' => null,
        ])->assertOk()->assertJsonPath('data.ingatkan_pada', null);

        $this->assertNull(HasilAkhir::find($hasilId)->ingatkan_pada);
    }

    public function test_pengingat_dengan_zona_waktu_disimpan_benar(): void
    {
        [$user, $token] = $this->buatPengguna();
        $hasilId = $this->buatHasil($token);

        $masaDepan = now()->addDays(2)->startOfMinute();
        $waktuWib = $masaDepan->copy()->setTimezone('Asia/Jakarta')->toIso8601String();

        $this->denganToken($token)->patchJson('/api/hasil/'.$hasilId.'/pengingat', [
            'ingatkan_pada' => $waktuWib,
        ])->assertOk();

        $this->assertTrue(HasilAkhir::find($hasilId)->ingatkan_pada->equalTo($masaDepan));
    }

    public function test_penghapusan_hasil_berhasil(): void
    {
        [$user, $token] = $this->buatPengguna();
        $hasilId = $this->buatHasil($token);

        $this->denganToken($token)->deleteJson('/api/hasil/'.$hasilId)
            ->assertOk()
            ->assertJsonPath('data.hasil_id', $hasilId);

        $this->assertSame(0, HasilAkhir::count());
        $this->denganToken($token)->getJson('/api/hasil/'.$hasilId)->assertStatus(404);
    }
}
