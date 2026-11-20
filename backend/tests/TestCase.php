<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;

abstract class TestCase extends BaseTestCase
{
    protected function buatPengguna(string $email = 'curator@contoh.test'): array
    {
        $user = User::factory()->create(['email' => $email]);
        $token = $user->createToken('uji')->plainTextToken;

        return [$user, $token];
    }

    protected function denganToken(string $token): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders([
            'Authorization' => 'Bearer '.$token,
            'Accept' => 'application/json',
        ]);
    }

    protected function dataInput(array $tambahan = []): array
    {
        return array_merge([
            'foto' => UploadedFile::fake()->create('makanan.jpg', 200, 'image/jpeg'),
            'waktu_menit' => 60,
            'tempat_simpan' => 'tertutup',
            'suhu' => 'ruang',
            'setuju_kirim_foto_ke_ai' => '1',
        ], $tambahan);
    }

    protected function buatSesi(string $token, array $tambahan = []): string
    {
        $respon = $this->denganToken($token)->post('/api/sesi', $this->dataInput($tambahan));
        $respon->assertStatus(201);

        return $respon->json('data.sesi_id');
    }

    protected function komponenPalsu(): array
    {
        return [
            ['nama' => 'nasi', 'kondisi' => 'basah', 'teknik' => 'kukus'],
            ['nama' => 'ayam', 'kondisi' => 'berminyak', 'teknik' => 'goreng'],
        ];
    }

    protected function sampaiPertanyaan(string $token, array $tambahan = []): array
    {
        $sesiId = $this->buatSesi($token, $tambahan);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/analisa')->assertOk();

        $respon = $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/konfirmasi', [
            'komponen' => $this->komponenPalsu(),
        ]);
        $respon->assertOk()->assertJsonPath('status', 'pertanyaan');

        return [$sesiId, $respon->json('data.pertanyaan')];
    }

    protected function jawabanDenganKode(array $pertanyaan, string $kode): array
    {
        $jawaban = [];

        foreach ($pertanyaan as $item) {
            $jawaban[(string) $item['nomor']] = $kode;
        }

        return $jawaban;
    }
}
