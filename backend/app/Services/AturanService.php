<?php

namespace App\Services;

use App\Models\AturanGlobalSuhu;
use App\Models\AturanKomponen;
use App\Models\Stage1Input;

class AturanService
{
    private $aturanKomponen = null;

    private $aturanGlobal = null;

    private function muatAturan(): void
    {
        if ($this->aturanKomponen !== null) {
            return;
        }

        $this->aturanKomponen = [];
        foreach (AturanKomponen::orderBy('id')->get() as $aturan) {
            $kunci = $this->buatKunci($aturan->nama, $aturan->kondisi, $aturan->teknik, $aturan->suhu);
            if (! isset($this->aturanKomponen[$kunci])) {
                $this->aturanKomponen[$kunci] = $aturan;
            }
        }

        $this->aturanGlobal = [];
        foreach (AturanGlobalSuhu::orderBy('id')->get() as $aturan) {
            if (! isset($this->aturanGlobal[$aturan->suhu])) {
                $this->aturanGlobal[$aturan->suhu] = $aturan;
            }
        }
    }

    private function buatKunci(string $nama, string $kondisi, string $teknik, string $suhu): string
    {
        return $nama.'|'.$kondisi.'|'.$teknik.'|'.$suhu;
    }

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
        $this->muatAturan();

        $komponen = null;
        $kunci = $this->buatKunci($nama, $kondisi, $teknik, $suhu);
        if (isset($this->aturanKomponen[$kunci])) {
            $komponen = $this->aturanKomponen[$kunci];
        }

        if ($komponen !== null) {
            return [
                'batas_menit' => $komponen->batas_menit,
                'teks_edukasi' => $komponen->teks_edukasi,
                'sumber_id' => $komponen->sumber_id,
                'peringatan_patogen' => $komponen->peringatan_patogen,
                'asal' => 'komponen',
            ];
        }

        $global = null;
        if (isset($this->aturanGlobal[$suhu])) {
            $global = $this->aturanGlobal[$suhu];
        }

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
