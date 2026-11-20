<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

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
