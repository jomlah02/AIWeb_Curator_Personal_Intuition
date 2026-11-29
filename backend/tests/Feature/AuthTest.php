<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\LinkResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_berhasil(): void
    {
        $respon = $this->postJson('/api/register', [
            'name' => 'Curator Uji',
            'email' => 'Uji@Contoh.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $respon->assertStatus(201)
            ->assertJsonPath('status', 'berhasil')
            ->assertJsonPath('data.user.email', 'uji@contoh.test');

        $this->assertNotEmpty($respon->json('data.token'));
        $this->assertDatabaseHas('users', ['email' => 'uji@contoh.test']);
    }

    public function test_register_gagal_jika_data_tidak_valid(): void
    {
        User::factory()->create(['email' => 'ada@contoh.test']);

        $respon = $this->postJson('/api/register', [
            'name' => '',
            'email' => 'ada@contoh.test',
            'password' => '123',
            'password_confirmation' => '456',
        ]);

        $respon->assertStatus(422)
            ->assertJsonPath('status', 'validasi_gagal')
            ->assertJsonStructure(['status', 'pesan', 'data' => ['errors' => ['name', 'email', 'password']]]);
    }

    public function test_login_berhasil(): void
    {
        User::factory()->create(['email' => 'masuk@contoh.test', 'password' => 'rahasia123']);

        $respon = $this->postJson('/api/login', [
            'email' => 'masuk@contoh.test',
            'password' => 'rahasia123',
        ]);

        $respon->assertOk()->assertJsonPath('status', 'berhasil');
        $this->assertNotEmpty($respon->json('data.token'));
    }

    public function test_login_gagal_jika_password_salah(): void
    {
        User::factory()->create(['email' => 'masuk@contoh.test', 'password' => 'rahasia123']);

        $respon = $this->postJson('/api/login', [
            'email' => 'masuk@contoh.test',
            'password' => 'salah-sekali',
        ]);

        $respon->assertStatus(422)->assertJsonPath('status', 'login_gagal');
    }

    public function test_logout_mencabut_token(): void
    {
        [$user, $token] = $this->buatPengguna();

        $this->denganToken($token)->postJson('/api/logout')->assertOk();

        $this->assertSame(0, PersonalAccessToken::count());
        $this->denganToken($token)->getJson('/api/user')->assertStatus(401);
    }

    public function test_api_terlindungi_autentikasi(): void
    {
        $this->getJson('/api/hasil')
            ->assertStatus(401)
            ->assertJsonPath('status', 'belum_login');

        $this->postJson('/api/sesi')->assertStatus(401);
        $this->getJson('/api/opsi')->assertStatus(401);
    }

    public function test_data_pengguna_bisa_diambil_dengan_token(): void
    {
        [$user, $token] = $this->buatPengguna();

        $this->denganToken($token)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->id);
    }

    public function test_lupa_password_mengirim_link_dan_reset_berhasil(): void
    {
        Notification::fake();
        [$user, $tokenLama] = $this->buatPengguna();

        $this->postJson('/api/lupa-password', ['email' => strtoupper($user->email)])
            ->assertOk()
            ->assertJsonPath('status', 'berhasil');

        Notification::assertSentTo($user, LinkResetPassword::class);
        $tokenReset = Notification::sent($user, LinkResetPassword::class)->first()->token;

        $this->postJson('/api/reset-password', [
            'token' => $tokenReset,
            'email' => $user->email,
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertOk()->assertJsonPath('status', 'berhasil');

        $this->assertSame(0, PersonalAccessToken::count());
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'passwordbaru1'])->assertOk();

        $this->postJson('/api/reset-password', [
            'token' => $tokenReset,
            'email' => $user->email,
            'password' => 'passwordbaru2',
            'password_confirmation' => 'passwordbaru2',
        ])->assertStatus(422)->assertJsonPath('status', 'token_tidak_valid');
    }

    public function test_lupa_password_email_tidak_terdaftar_tetap_berhasil(): void
    {
        Notification::fake();

        $this->postJson('/api/lupa-password', ['email' => 'tidakada@contoh.test'])
            ->assertOk()
            ->assertJsonPath('status', 'berhasil');

        Notification::assertNothingSent();
    }

    public function test_reset_password_token_salah_ditolak(): void
    {
        [$user] = $this->buatPengguna();

        $this->postJson('/api/reset-password', [
            'token' => 'token-asal',
            'email' => $user->email,
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertStatus(422)->assertJsonPath('status', 'token_tidak_valid');
    }
}
