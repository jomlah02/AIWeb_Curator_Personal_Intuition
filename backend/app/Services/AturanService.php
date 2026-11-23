<?php

namespace App\Services;

use App\Models\AturanGlobalSuhu;
use App\Models\AturanKomponen;
use App\Models\Stage1Input;

class AturanService
{
    public function cek(Stage1Input $input, string $nama, string $kondisi, string $teknik): array
    {
        $aturan = $this->cariAturan($input->suhu, $nama, $kondisi, $teknik);

        $hasil = [
            'nama' => $nama,
            'kondisi' => $kondisi,
            'teknik' => $teknik,
            'hasil_cek' => 'tanpa_aturan',
            'batas_menit' => null,
            'teks_edukasi' => $aturan['teks_edukasi'],
            'sumber_id' => $aturan['sumber_id'],
            'peringatan_patogen' => $aturan['peringatan_patogen'],
            'asal_aturan' => $aturan['asal'],
        ];

        if ($aturan['batas_menit'] === null) {
            return $hasil;
        }

        $batas = $this->batasEfektif($input, $aturan['batas_menit']);
        $hasil['batas_menit'] = $batas;

        if ($input->waktu_menit > $batas) {
            $hasil['hasil_cek'] = 'melewati_batas';

            return $hasil;
        }

        $hasil['hasil_cek'] = 'lolos';

        return $hasil;
    }

    public function cariAturan(string $suhu, string $nama, string $kondisi, string $teknik): array
    {
        $komponen = AturanKomponen::where('nama', $nama)
            ->where('kondisi', $kondisi)
            ->where('teknik', $teknik)
            ->where('suhu', $suhu)
            ->first();

        if ($komponen !== null) {
            return [
                'batas_menit' => $komponen->batas_menit,
                'teks_edukasi' => $komponen->teks_edukasi,
                'sumber_id' => $komponen->sumber_id,
                'peringatan_patogen' => $komponen->peringatan_patogen,
                'asal' => 'komponen',
            ];
        }

        $global = AturanGlobalSuhu::where('suhu', $suhu)->first();

        if ($global === null) {
            return [
                'batas_menit' => null,
                'teks_edukasi' => null,
                'sumber_id' => null,
                'peringatan_patogen' => true,
                'asal' => 'tidak_ada',
            ];
        }

        return [
            'batas_menit' => $global->batas_menit,
            'teks_edukasi' => $global->teks_edukasi,
            'sumber_id' => $global->sumber_id,
            'peringatan_patogen' => true,
            'asal' => 'global',
        ];
    }

    public function batasEfektif(Stage1Input $input, int $batas): int
    {
        if ($input->suhu !== 'ruang') {
            return $batas;
        }

        if ($input->suhu_angka === null) {
            return $batas;
        }

        if ($input->suhu_angka <= config('cupi.suhu_lingkungan_panas')) {
            return $batas;
        }

        if ($batas > config('cupi.batas_suhu_ruang_umum_menit')) {
            return $batas;
        }

        return min($batas, config('cupi.batas_ruang_lingkungan_panas_menit'));
    }

    public function batasTerketatUntukSuhu(array $komponen, string $suhu): ?int
    {
        $terketat = null;

        foreach ($komponen as $item) {
            $aturan = $this->cariAturan($suhu, $item['nama'], $item['kondisi'], $item['teknik']);

            if ($aturan['batas_menit'] === null) {
                continue;
            }

            if ($terketat === null || $aturan['batas_menit'] < $terketat) {
                $terketat = $aturan['batas_menit'];
            }
        }

        return $terketat;
    }
}
