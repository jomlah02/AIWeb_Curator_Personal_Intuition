<?php

namespace App\Http\Controllers;

use App\Models\HasilAkhir;
use App\Models\User;
use App\Services\HasilService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class HasilController extends Controller
{
    private HasilService $hasilService;

    public function __construct(HasilService $hasilService)
    {
        $this->hasilService = $hasilService;
    }

    public function index(Request $request): JsonResponse
    {
        $daftar = [];

        $semua = HasilAkhir::where('user_id', $request->user()->id)
            ->orderByDesc('dinilai_pada')
            ->orderByDesc('id')
            ->get();

        foreach ($semua as $hasil) {
            $daftar[] = $this->hasilService->formatDaftar($hasil);
        }

        return $this->respon('berhasil', 'Daftar hasil tersimpan.', ['hasil' => $daftar]);
    }

    public function tampil(Request $request, string $id): JsonResponse
    {
        $hasil = $this->cariMilik($request->user(), $id);

        if ($hasil === null) {
            return $this->responTidakDitemukan();
        }

        return $this->respon('berhasil', 'Detail hasil.', $this->hasilService->formatDetail($hasil));
    }

    public function pengingat(Request $request, string $id): JsonResponse
    {
        $hasil = $this->cariMilik($request->user(), $id);

        if ($hasil === null) {
            return $this->responTidakDitemukan();
        }

        $data = $request->validate([
            'ingatkan_pada' => ['present', 'nullable', 'date', 'after:now'],
        ], [
            'ingatkan_pada.after' => 'Waktu pengingat harus di masa mendatang.',
        ]);

        $waktu = null;
        if ($data['ingatkan_pada'] !== null) {
            $waktu = Carbon::parse($data['ingatkan_pada'])->setTimezone(config('app.timezone'));
        }

        $hasil->update(['ingatkan_pada' => $waktu]);

        return $this->respon('berhasil', 'Pengingat disimpan.', $this->hasilService->formatDetail($hasil->fresh()));
    }

    public function hapus(Request $request, string $id): JsonResponse
    {
        $hasil = $this->cariMilik($request->user(), $id);

        if ($hasil === null) {
            return $this->responTidakDitemukan();
        }

        $hasil->delete();

        return $this->respon('berhasil', 'Hasil sudah dihapus.', ['hasil_id' => (int) $id]);
    }

    private function cariMilik(User $user, string $id): ?HasilAkhir
    {
        if (! ctype_digit($id)) {
            return null;
        }

        return HasilAkhir::where('id', (int) $id)->where('user_id', $user->id)->first();
    }

    private function responTidakDitemukan(): JsonResponse
    {
        return $this->respon('tidak_ditemukan', 'Hasil tidak ditemukan.', [], 404);
    }
}
