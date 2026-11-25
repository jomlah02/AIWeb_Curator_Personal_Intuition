<?php

namespace App\Services;

use App\Models\AturanKomponen;
use App\Models\AturanPatogen;
use App\Models\Stage1Input;

class AturanService
{
    private $aturanBasi = null;

    private $aturanPatogen = null;

    private function muatAturan(): void
    {
        if ($this->aturanBasi !== null) {
            return;
        }

        $this->aturanBasi = [];
        foreach (AturanKomponen::orderBy('id')->get() as $aturan) {
            $kunci = $this->buatKunci([$aturan->nama, $aturan->kondisi, $aturan->teknik, $aturan->suhu]);
            if (! isset($this->aturanBasi[$kunci])) {
                $this->aturanBasi[$kunci] = $aturan;
            }
        }

        $this->aturanPatogen = [];
        foreach (AturanPatogen::orderBy('id')->get() as $aturan) {
            $kunci = $this->buatKunci([$aturan->kondisi, $aturan->suhu]);
            if (! isset($this->aturanPatogen[$kunci])) {
                $this->aturanPatogen[$kunci] = $aturan;
            }
        }
    }

    private function buatKunci(array $bagian): string
    {
        return implode('|', $bagian);
    }

    public function cek(Stage1Input $input, string $nama, string $kondisi, string $teknik): array
    {
        $basi = $this->cekBasi($input, $nama, $kondisi, $teknik);
        $patogen = $this->cekPatogen($input, $kondisi);

        return [
            'nama' => $nama,
            'kondisi' => $kondisi,
            'teknik' => $teknik,
            'hasil_cek' => $basi['hasil'],
            'batas_menit' => $basi['batas_menit'],
            'teks_edukasi' => $basi['teks_edukasi'],
            'sumber_id' => $basi['sumber_id'],
            'cek_patogen' => $patogen['hasil'],
            'batas_patogen_menit' => $patogen['batas_menit'],
            'teks_patogen' => $patogen['teks_edukasi'],
            'sumber_patogen_id' => $patogen['sumber_id'],
        ];
    }

    public function cekBasi(Stage1Input $input, string $nama, string $kondisi, string $teknik): array
    {
        $aturan = $this->cariAturanBasi($input->suhu, $nama, $kondisi, $teknik);

        if ($aturan === null) {
            return [
                'hasil' => 'tanpa_aturan',
                'batas_menit' => null,
                'teks_edukasi' => null,
                'sumber_id' => null,
            ];
        }

        $hasil = 'lolos';
        if ($input->waktu_menit > $aturan->batas_menit) {
            $hasil = 'melewati_batas';
        }

        return [
            'hasil' => $hasil,
            'batas_menit' => $aturan->batas_menit,
            'teks_edukasi' => $aturan->teks_edukasi,
            'sumber_id' => $aturan->sumber_id,
        ];
    }

    public function cekPatogen(Stage1Input $input, string $kondisi): array
    {
        $aturan = $this->cariAturanPatogen($input->suhu, $kondisi);

        if ($aturan === null) {
            return [
                'hasil' => 'tanpa_batas',
                'batas_menit' => null,
                'teks_edukasi' => null,
                'sumber_id' => null,
            ];
        }

        if ($aturan->batas_menit === null) {
            return [
                'hasil' => 'tanpa_batas',
                'batas_menit' => null,
                'teks_edukasi' => $aturan->teks_edukasi,
                'sumber_id' => $aturan->sumber_id,
            ];
        }

        $batas = $this->batasEfektif($input, $aturan->batas_menit);

        $hasil = 'lolos';
        if ($input->waktu_menit > $batas) {
            $hasil = 'melewati_batas';
        }

        return [
            'hasil' => $hasil,
            'batas_menit' => $batas,
            'teks_edukasi' => $aturan->teks_edukasi,
            'sumber_id' => $aturan->sumber_id,
        ];
    }

    public function cariAturanBasi(string $suhu, string $nama, string $kondisi, string $teknik): ?AturanKomponen
    {
        $this->muatAturan();

        $kunci = $this->buatKunci([$nama, $kondisi, $teknik, $suhu]);
        if (isset($this->aturanBasi[$kunci])) {
            return $this->aturanBasi[$kunci];
        }

        return null;
    }

    public function cariAturanPatogen(string $suhu, string $kondisi): ?AturanPatogen
    {
        $this->muatAturan();

        $kunci = $this->buatKunci([$kondisi, $suhu]);
        if (isset($this->aturanPatogen[$kunci])) {
            return $this->aturanPatogen[$kunci];
        }

        return null;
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

        return min($batas, config('cupi.batas_ruang_lingkungan_panas_menit'));
    }

    public function batasTerketatUntukSuhu(array $komponen, string $suhu): ?int
    {
        $terketat = null;

        foreach ($komponen as $item) {
            $daftarBatas = [];

            $basi = $this->cariAturanBasi($suhu, $item['nama'], $item['kondisi'], $item['teknik']);
            if ($basi !== null) {
                $daftarBatas[] = $basi->batas_menit;
            }

            $patogen = $this->cariAturanPatogen($suhu, $item['kondisi']);
            if ($patogen !== null && $patogen->batas_menit !== null) {
                $daftarBatas[] = $patogen->batas_menit;
            }

            foreach ($daftarBatas as $batas) {
                if ($terketat === null || $batas < $terketat) {
                    $terketat = $batas;
                }
            }
        }

        return $terketat;
    }
}
