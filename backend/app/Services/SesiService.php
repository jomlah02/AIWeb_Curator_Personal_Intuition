<?php

namespace App\Services;

use App\Models\ChatSesi;
use App\Models\Stage1Input;
use App\Models\Stage2Analisa;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SesiService
{
    private AturanService $aturan;

    public function __construct(AturanService $aturan)
    {
        $this->aturan = $aturan;
    }

    public function cariMilik(User $user, string $id): ?ChatSesi
    {
        if (! Str::isUuid($id)) {
            return null;
        }

        return ChatSesi::where('id', $id)->where('user_id', $user->id)->first();
    }

    public function sesiAktif(User $user): ?ChatSesi
    {
        return ChatSesi::where('user_id', $user->id)
            ->where('status', '!=', 'selesai')
            ->orderByDesc('created_at')
            ->first();
    }

    public function langkah(ChatSesi $sesi): string
    {
        if ($sesi->status === 'selesai') {
            return 'selesai';
        }

        if ($sesi->status === 'menunggu_keputusan') {
            return 'keputusan';
        }

        $analisa = $this->analisaTerakhir($sesi);
        if ($analisa === null) {
            return 'analisa';
        }

        if (! $analisa->komponen()->exists()) {
            return 'konfirmasi_identitas';
        }

        if ($sesi->hasil()->exists()) {
            return 'selesai';
        }

        return 'pertanyaan';
    }

    public function analisaTerakhir(ChatSesi $sesi): ?Stage2Analisa
    {
        if ($sesi->relationLoaded('analisa_terakhir')) {
            return $sesi->getRelation('analisa_terakhir');
        }

        $analisa = $sesi->analisa()->orderByDesc('id')->first();
        $sesi->setRelation('analisa_terakhir', $analisa);

        return $analisa;
    }

    public function ingatAnalisaTerakhir(ChatSesi $sesi, Stage2Analisa $analisa): void
    {
        $sesi->setRelation('analisa_terakhir', $analisa);
    }

    public function sisaKoreksi(ChatSesi $sesi): int
    {
        $koreksi = max(0, $sesi->analisa()->count() - 1);

        return max(0, config('cupi.maks_koreksi_identitas') - $koreksi);
    }

    public function dataKonfirmasi(ChatSesi $sesi, Stage2Analisa $analisa): array
    {
        $komponen = [];

        foreach ($analisa->json_mentah['komponen'] as $item) {
            $komponen[] = [
                'nama' => $item['nama'],
                'kondisi' => $item['kondisi'],
                'teknik' => $item['teknik'],
            ];
        }

        return [
            'sesi_id' => $sesi->id,
            'langkah' => 'konfirmasi_identitas',
            'nama_makanan' => $analisa->nama_makanan,
            'porsi_orang' => $analisa->porsi_orang,
            'komponen' => $komponen,
            'ketidaksesuaian_data' => $analisa->json_mentah['ketidaksesuaian_data'],
            'kondisi_visual' => $analisa->json_mentah['kondisi_visual'],
            'sisa_koreksi' => $this->sisaKoreksi($sesi),
        ];
    }

    public function hasilCekKomponen(ChatSesi $sesi): array
    {
        $analisa = $this->analisaTerakhir($sesi);
        if ($analisa === null) {
            return [];
        }

        $input = $sesi->input;
        $hasil = [];

        foreach ($analisa->komponen()->orderBy('id')->get() as $komponen) {
            $cek = $this->aturan->cek($input, $komponen->nama, $komponen->kondisi, $komponen->teknik);
            $cek['hasil_cek'] = $komponen->hasil_cek;
            $hasil[] = $cek;
        }

        return $hasil;
    }

    public function komponenMelewatiBatas(array $hasilCek): array
    {
        $daftar = [];

        foreach ($hasilCek as $cek) {
            if ($cek['hasil_cek'] !== 'melewati_batas') {
                continue;
            }

            $daftar[] = [
                'nama' => $cek['nama'],
                'kondisi' => $cek['kondisi'],
                'teknik' => $cek['teknik'],
                'batas_menit' => $cek['batas_menit'],
                'teks_edukasi' => $cek['teks_edukasi'],
            ];
        }

        return $daftar;
    }

    public function pertanyaanAktif(ChatSesi $sesi, array $hasilCek): array
    {
        $analisa = $this->analisaTerakhir($sesi);
        if ($analisa === null) {
            return [];
        }

        $jamurTerlihat = $analisa->json_mentah['jamur_terlihat'] === true;
        $hasil = [];

        foreach ($analisa->json_mentah['pertanyaan'] as $pertanyaan) {
            $indeks = $pertanyaan['komponen_ke'];

            if (! isset($hasilCek[$indeks])) {
                continue;
            }
            if ($hasilCek[$indeks]['hasil_cek'] === 'melewati_batas') {
                continue;
            }
            if ($jamurTerlihat && $pertanyaan['indera'] === 'penciuman') {
                continue;
            }

            $hasil[] = $pertanyaan;
        }

        return $hasil;
    }

    public function pertanyaanPublik(array $pertanyaan): array
    {
        $hasil = [];

        foreach ($pertanyaan as $item) {
            $opsi = [];

            foreach ($item['opsi'] as $satu) {
                $opsi[] = ['kode' => $satu['kode'], 'teks' => $satu['teks']];
            }

            $hasil[] = [
                'nomor' => $item['nomor'],
                'komponen_ke' => $item['komponen_ke'],
                'indera' => $item['indera'],
                'instruksi_cek' => $item['instruksi_cek'],
                'opsi' => $opsi,
            ];
        }

        return $hasil;
    }

    public function ringkasanInput(Stage1Input $input): array
    {
        return [
            'ada_foto' => $input->jalur_foto !== null,
            'nama_makanan' => $input->nama_makanan,
            'waktu_menit' => $input->waktu_menit,
            'tempat_simpan' => $input->tempat_simpan,
            'suhu' => $input->suhu,
            'tanggal_spesifik' => $input->tanggalSpesifikTeks(),
            'tempat_detail' => $input->tempat_detail,
            'suhu_angka' => $input->suhu_angka,
            'kelembaban_simpan' => $input->kelembaban_simpan,
            'kelembaban_angka' => $input->kelembaban_angka,
            'detail_tambahan' => $input->detail_tambahan,
        ];
    }

    public function hapus(ChatSesi $sesi, bool $hapusHasil): void
    {
        $jalurFoto = null;
        $input = $sesi->input;
        if ($input !== null) {
            $jalurFoto = $input->jalur_foto;
        }

        DB::beginTransaction();
        try {
            if ($hapusHasil) {
                $sesi->hasil()->delete();
            }

            $sesi->delete();

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        if ($jalurFoto !== null) {
            Storage::disk(config('cupi.foto_disk'))->delete($jalurFoto);
        }
    }
}
