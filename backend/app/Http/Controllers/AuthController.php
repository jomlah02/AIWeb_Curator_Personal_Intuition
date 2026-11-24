<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\LinkResetPassword;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => $data['password'],
        ]);

        $token = $user->createToken('cupi-web')->plainTextToken;

        return $this->respon('berhasil', 'Akun berhasil dibuat.', [
            'token' => $token,
            'user' => $this->dataUser($user),
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower($data['email']))->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            return $this->respon('login_gagal', 'Email atau password salah.', [], 422);
        }

        $token = $user->createToken('cupi-web')->plainTextToken;

        return $this->respon('berhasil', 'Berhasil masuk.', [
            'token' => $token,
            'user' => $this->dataUser($user),
        ]);
    }

    public function lupaPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $user = User::where('email', strtolower($data['email']))->first();

        if ($user !== null) {
            $token = Password::createToken($user);
            $user->notify(new LinkResetPassword($token));
        }

        return $this->respon('berhasil', 'Kalau email itu terdaftar, link reset password sudah dikirim. Cek kotak masuk emailmu.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::where('email', strtolower($data['email']))->first();

        if ($user === null || ! Password::tokenExists($user, $data['token'])) {
            return $this->respon('token_tidak_valid', 'Link reset tidak valid atau sudah kedaluwarsa. Minta link baru.', [], 422);
        }

        $user->password = $data['password'];
        $user->save();

        Password::deleteToken($user);
        $user->tokens()->delete();

        return $this->respon('berhasil', 'Password berhasil diganti. Silakan masuk dengan password baru.');
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();
        $token->delete();

        return $this->respon('berhasil', 'Berhasil keluar.');
    }

    public function saya(Request $request): JsonResponse
    {
        return $this->respon('berhasil', 'Data pengguna.', [
            'user' => $this->dataUser($request->user()),
        ]);
    }

    private function dataUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ];
    }
}
