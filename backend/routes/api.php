<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HasilController;
use App\Http\Controllers\SesiController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/lupa-password', [AuthController::class, 'lupaPassword'])->middleware('throttle:5,1');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'saya']);

    Route::get('/opsi', [SesiController::class, 'opsi']);

    Route::get('/sesi', [SesiController::class, 'aktif']);
    Route::post('/sesi', [SesiController::class, 'buat']);
    Route::get('/sesi/{sesi}', [SesiController::class, 'tampil']);
    Route::delete('/sesi/{sesi}', [SesiController::class, 'hapus']);
    Route::post('/sesi/{sesi}/analisa', [SesiController::class, 'analisa']);
    Route::post('/sesi/{sesi}/koreksi-identitas', [SesiController::class, 'koreksiIdentitas']);
    Route::post('/sesi/{sesi}/konfirmasi', [SesiController::class, 'konfirmasi']);
    Route::post('/sesi/{sesi}/keputusan', [SesiController::class, 'keputusan']);
    Route::post('/sesi/{sesi}/jawaban', [SesiController::class, 'jawaban']);

    Route::get('/hasil', [HasilController::class, 'index']);
    Route::get('/hasil/{id}', [HasilController::class, 'tampil']);
    Route::patch('/hasil/{id}/pengingat', [HasilController::class, 'pengingat']);
    Route::delete('/hasil/{id}', [HasilController::class, 'hapus']);
});
