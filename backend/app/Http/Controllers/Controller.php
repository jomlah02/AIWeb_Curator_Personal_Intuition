<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class Controller
{
    protected function respon(string $status, string $pesan, array $data = [], int $kode = 200): JsonResponse
    {
        return response()->json([
            'status' => $status,
            'pesan' => $pesan,
            'data' => (object) $data,
        ], $kode);
    }
}
