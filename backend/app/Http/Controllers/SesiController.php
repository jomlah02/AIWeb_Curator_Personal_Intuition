<?php

namespace App\Http\Controllers;

use App\Models\ChatSesi;
use App\Models\KomponenMakanan;
use App\Models\OpsiAtribut;
use App\Models\Stage1Input;
use App\Models\Stage2Analisa;
use App\Models\Stage3Jawaban;
use App\Services\AiService;
use App\Services\AturanService;
use App\Services\FotoService;
use App\Services\HasilService;
use App\Services\SesiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class SesiController extends Controller
{
    private SesiService $sesiService;

    private AiService $ai;

    private AturanService $aturan;

    private HasilService $hasilService;

    private FotoService $foto;

    public function __construct(SesiService $sesiService, AiService $ai, AturanService $aturan, HasilService $hasilService, FotoService $foto)
    {
        $this->foto = $foto;
        $this->sesiService = $sesiService;
        $this->ai = $ai;
        $this->aturan = $aturan;
        $this->hasilService = $hasilService;
    }

    public function opsi(): JsonResponse
    {
        $hasil = ['nama' => [], 'kondisi' => [], 'teknik' => [], 'suhu' => []];

        foreach (OpsiAtribut::orderBy('id')->get() as $opsi) {
            $hasil[$opsi->jenis][] = [
                'kode' => $opsi->kode,
                'label' => $opsi->label,
                'definisi' => $opsi->definisi,
                'contoh' => $opsi->contoh,
            ];
        }

        return $this->respon('berhasil', 'Daftar opsi atribut.', $hasil);
    }

    public function aktif(Request $request): JsonResponse
    {
        $sesi = $this->sesiService->sesiAktif($request->user());

        if ($sesi === null) {
            return $this->respon('tidak_ada_sesi', 'Tidak ada sesi yang sedang berjalan.');
        }

        return $this->responPerLangkah($sesi);
    }

    public function buat(Request $request): JsonResponse
    {
        $user = $request->user();
        $kunciBatas = 'sesi-harian:'.$user->id.':'.now()->format('Y-m-d');

        if (RateLimiter::tooManyAttempts($kunciBatas, config('cupi.batas_sesi_per_hari'))) {
            return $this->respon('batas_harian', 'Batas 20 sesi analisis per hari sudah tercapai. Coba lagi besok.', [], 429);
        }

        $data = $request->validate([
            'foto' => ['nullable', 'required_without:nama_makanan', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('cupi.maks_ukuran_foto_kb')],
            'nama_makanan' => ['nullable', 'required_without:foto', 'string', 'min:2', 'max:100'],
            'waktu_pilihan' => ['nullable', 'in:'.implode(',', array_keys(config('cupi.pilihan_waktu')))],
            'waktu_menit' => ['required_without:waktu_pilihan', 'nullable', 'integer', 'min:1', 'max:525600'],
            'tempat_simpan' => ['required', 'in:terbuka,tertutup'],
            'suhu' => ['required', 'in:freezer,dingin,ruang,panas'],
            'setuju_kirim_foto_ke_ai' => ['exclude_without:foto', 'accepted'],
            'tanggal_spesifik' => ['nullable', 'date', 'before_or_equal:today'],
            'tempat_detail' => ['nullable', 'string', 'max:500'],
            'suhu_angka' => ['nullable', 'numeric', 'between:-50,150'],
            'kelembaban_simpan' => ['nullable', 'in:terlalu_kering,normal,terlalu_lembab'],
            'kelembaban_angka' => ['nullable', 'numeric', 'between:0,100'],
            'detail_tambahan' => ['nullable', 'string', 'max:1000'],
            'panas_terus_terjaga' => ['nullable', 'in:0,1,true,false'],
        ], [
            'foto.required_without' => 'Isi salah satu: foto makanan atau nama makanan.',
            'nama_makanan.required_without' => 'Isi salah satu: foto makanan atau nama makanan.',
            'nama_makanan.min' => 'Nama makanan minimal 2 huruf.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',
            'setuju_kirim_foto_ke_ai.accepted' => 'Kamu perlu menyetujui foto dikirim ke sistem untuk dianalisis.',
        ]);

        if (isset($data['waktu_pilihan'])) {
            $data['waktu_menit'] = config('cupi.pilihan_waktu')[$data['waktu_pilihan']]['menit'];
        }

        $suhu = $data['suhu'];
        $detail = null;
        if (isset($data['detail_tambahan'])) {
            $detail = trim($data['detail_tambahan']);
        }

        if ($suhu === 'panas' && $data['waktu_menit'] > config('cupi.menit_panas_perlu_konfirmasi')) {
            if (! $request->filled('panas_terus_terjaga')) {
                return $this->respon('butuh_konfirmasi_panas', 'Apakah makanan ini terus dijaga di atas 60°C selama itu?', [], 422);
            }

            if (! $request->boolean('panas_terus_terjaga')) {
                $suhu = 'ruang';
                $detail = trim($detail.' Makanan tidak terus dijaga di atas 60°C selama penyimpanan, sehingga dihitung sebagai suhu ruang.');
            }
        }

        $namaMakanan = null;
        if (isset($data['nama_makanan'])) {
            $namaMakanan = trim($data['nama_makanan']);
        }

        $jalurFoto = null;
        if ($request->hasFile('foto')) {
            $jalurFoto = $this->foto->simpan($request->file('foto'));
        }

        if ($detail === '') {
            $detail = null;
        }

        DB::beginTransaction();
        try {
            $sesi = ChatSesi::create(['user_id' => $user->id, 'status' => 'berjalan']);

            Stage1Input::create([
                'chat_sesi_id' => $sesi->id,
                'user_id' => $user->id,
                'jalur_foto' => $jalurFoto,
                'nama_makanan' => $namaMakanan,
                'waktu_menit' => $data['waktu_menit'],
                'tempat_simpan' => $data['tempat_simpan'],
                'suhu' => $suhu,
                'tanggal_spesifik' => $request->input('tanggal_spesifik'),
                'tempat_detail' => $request->input('tempat_detail'),
                'suhu_angka' => $request->input('suhu_angka'),
                'kelembaban_simpan' => $request->input('kelembaban_simpan'),
                'kelembaban_angka' => $request->input('kelembaban_angka'),
                'detail_tambahan' => $detail,
            ]);

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            if ($jalurFoto !== null) {
                $this->foto->hapus($jalurFoto);
            }
            throw $e;
        }

        RateLimiter::hit($kunciBatas, now()->secondsUntilEndOfDay() + 1);

        return $this->respon('sesi_dibuat', 'Sesi analisis dibuat.', [
            'sesi_id' => $sesi->id,
            'langkah' => 'analisa',
            'input' => $this->sesiService->ringkasanInput($sesi->input),
        ], 201);
    }

    public function tampil(Request $request, string $sesi): JsonResponse
    {
        $dataSesi = $this->sesiService->cariMilik($request->user(), $sesi);

        if ($dataSesi === null) {
            return $this->responTidakDitemukan();
        }

        return $this->responPerLangkah($dataSesi);
    }

    public function analisa(Request $request, string $sesi): JsonResponse
    {
        $dataSesi = $this->sesiService->cariMilik($request->user(), $sesi);

        if ($dataSesi === null) {
            return $this->responTidakDitemukan();
        }

        $langkah = $this->sesiService->langkah($dataSesi);
        if ($langkah !== 'analisa') {
            return $this->responUrutanSalah($langkah);
        }

        return $this->jalankanAnalisa($dataSesi, null);
    }

    public function koreksiIdentitas(Request $request, string $sesi): JsonResponse
    {
        $dataSesi = $this->sesiService->cariMilik($request->user(), $sesi);

        if ($dataSesi === null) {
            return $this->responTidakDitemukan();
        }

        $langkah = $this->sesiService->langkah($dataSesi);
        if ($langkah !== 'konfirmasi_identitas') {
            return $this->responUrutanSalah($langkah);
        }

        $data = $request->validate([
            'nama_makanan' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        if ($this->sesiService->sisaKoreksi($dataSesi) <= 0) {
            return $this->respon('batas_koreksi', 'Koreksi identitas hanya bisa dilakukan '.config('cupi.maks_koreksi_identitas').' kali.', [], 422);
        }

        $namaBaru = trim($data['nama_makanan']);
        $dataSesi->input->update(['nama_makanan' => $namaBaru]);

        return $this->jalankanAnalisa($dataSesi, $namaBaru);
    }

    public function konfirmasi(Request $request, string $sesi): JsonResponse
    {
        $dataSesi = $this->sesiService->cariMilik($request->user(), $sesi);

        if ($dataSesi === null) {
            return $this->responTidakDitemukan();
        }

        $langkah = $this->sesiService->langkah($dataSesi);
        if ($langkah !== 'konfirmasi_identitas') {
            return $this->responUrutanSalah($langkah);
        }

        $data = $request->validate([
            'komponen' => ['required', 'array', 'min:1'],
            'komponen.*.nama' => ['required', 'string', 'max:50'],
            'komponen.*.kondisi' => ['required', 'string', 'max:50'],
            'komponen.*.teknik' => ['required', 'string', 'max:50'],
        ]);

        $analisa = $this->sesiService->analisaTerakhir($dataSesi);
        $dariAi = $analisa->json_mentah['komponen'];
        $dikirim = array_values($data['komponen']);

        if (count($dikirim) !== count($dariAi)) {
            return $this->respon('komponen_tidak_sesuai', 'Jumlah komponen harus sama dengan hasil analisis terakhir.', [], 422);
        }

        $opsi = $this->ai->daftarOpsi();

        foreach ($dikirim as $indeks => $item) {
            if ($item['nama'] !== $dariAi[$indeks]['nama']) {
                return $this->respon('komponen_tidak_sesuai', 'Urutan dan nama komponen harus sama dengan hasil analisis terakhir.', [], 422);
            }

            $valid = array_key_exists($item['nama'], $opsi['nama'])
                && array_key_exists($item['kondisi'], $opsi['kondisi'])
                && array_key_exists($item['teknik'], $opsi['teknik']);

            if (! $valid) {
                return $this->respon('atribut_tidak_valid', 'Kondisi atau teknik komponen tidak ada di daftar opsi.', [], 422);
            }
        }

        $input = $dataSesi->input;
        $analisa = $this->analisaUlangKalauBerubah($dataSesi, $analisa, $dikirim);
        $hasilCek = [];

        foreach ($dikirim as $item) {
            $hasilCek[] = $this->aturan->cek($input, $item['nama'], $item['kondisi'], $item['teknik']);
        }

        DB::beginTransaction();
        try {
            foreach ($hasilCek as $cek) {
                KomponenMakanan::create([
                    'stage2_id' => $analisa->id,
                    'chat_sesi_id' => $dataSesi->id,
                    'user_id' => $dataSesi->user_id,
                    'nama' => $cek['nama'],
                    'kondisi' => $cek['kondisi'],
                    'teknik' => $cek['teknik'],
                    'hasil_cek' => $cek['hasil_cek'],
                    'cek_patogen' => $cek['cek_patogen'],
                ]);
            }

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $this->responPertanyaan($dataSesi, $hasilCek);
    }

    public function jawaban(Request $request, string $sesi): JsonResponse
    {
        $dataSesi = $this->sesiService->cariMilik($request->user(), $sesi);

        if ($dataSesi === null) {
            return $this->responTidakDitemukan();
        }

        $langkah = $this->sesiService->langkah($dataSesi);
        if ($langkah === 'selesai') {
            return $this->respon('sudah_selesai', 'Hasil akhir untuk sesi ini sudah ada.', ['sesi_id' => $dataSesi->id], 409);
        }
        if ($langkah !== 'pertanyaan') {
            return $this->responUrutanSalah($langkah);
        }

        $hasilCek = $this->sesiService->hasilCekKomponen($dataSesi);
        $pertanyaan = $this->sesiService->pertanyaanAktif($dataSesi, $hasilCek);
        $tersimpan = $dataSesi->jawaban;

        if ($tersimpan !== null) {
            $jawaban = $tersimpan->json_jawaban;
        } else {
            $request->validate([
                'jawaban' => ['present', 'array'],
            ]);

            $galat = $this->periksaJawaban($pertanyaan, $request->input('jawaban'));
            if ($galat !== null) {
                return $this->respon('validasi_gagal', $galat, [], 422);
            }

            $jawaban = $this->rapikanJawaban($pertanyaan, $request->input('jawaban'));

            Stage3Jawaban::create([
                'chat_sesi_id' => $dataSesi->id,
                'user_id' => $dataSesi->user_id,
                'json_jawaban' => $jawaban,
            ]);
        }

        $analisa = $this->sesiService->analisaTerakhir($dataSesi);
        $konteks = $this->hasilService->konteksAiKedua($dataSesi, $analisa, $hasilCek, $pertanyaan, $jawaban);
        $aiKedua = $this->ai->analisaKedua($konteks);

        if ($aiKedua === null) {
            $saran = 'Jawabanmu sudah tersimpan. Coba kirim lagi beberapa saat lagi.';
            if ($this->ai->sedangSibuk()) {
                $saran = 'Sistem analisis sedang ramai. Jawabanmu sudah tersimpan, tunggu 1-2 menit lalu coba lagi.';
            }

            return $this->respon('tidak_bisa_dinilai', 'Sistem belum bisa menyusun hasil akhir.', [
                'bisa_coba_lagi' => true,
                'saran' => $saran,
            ]);
        }

        $hasil = $this->hasilService->simpan($dataSesi, $analisa, $hasilCek, $pertanyaan, $jawaban, $konteks, $aiKedua);

        return $this->respon('selesai', 'Hasil akhir sudah tersimpan.', $this->hasilService->formatDetail($hasil));
    }

    public function hapus(Request $request, string $sesi): JsonResponse
    {
        $dataSesi = $this->sesiService->cariMilik($request->user(), $sesi);

        if ($dataSesi === null) {
            return $this->responTidakDitemukan();
        }

        $hapusHasil = $request->boolean('hapus_hasil');
        $id = $dataSesi->id;

        $this->sesiService->hapus($dataSesi, $hapusHasil);

        return $this->respon('berhasil', 'Sesi sudah dihapus.', [
            'sesi_id' => $id,
            'hasil_ikut_dihapus' => $hapusHasil,
        ]);
    }

    private function analisaUlangKalauBerubah(ChatSesi $sesi, Stage2Analisa $analisa, array $dikirim): Stage2Analisa
    {
        $dariAi = $analisa->json_mentah['komponen'];
        $berubah = false;

        foreach ($dikirim as $indeks => $item) {
            if ($item['kondisi'] !== $dariAi[$indeks]['kondisi'] || $item['teknik'] !== $dariAi[$indeks]['teknik']) {
                $berubah = true;
            }
        }

        if (! $berubah) {
            return $analisa;
        }

        $komponenTetap = [];
        foreach ($dikirim as $indeks => $item) {
            $komponenTetap[] = [
                'nama' => $item['nama'],
                'kondisi' => $item['kondisi'],
                'teknik' => $item['teknik'],
                'jumlah' => $dariAi[$indeks]['jumlah'],
            ];
        }

        $hasil = $this->ai->analisaPertama($sesi->input, null, $komponenTetap);

        if ($hasil === null || $hasil['bisa_dinilai'] === false || count($hasil['komponen']) !== count($komponenTetap)) {
            return $analisa;
        }

        $json = $hasil;
        $json['komponen'] = $komponenTetap;
        $json['ada_foto'] = $sesi->input->jalur_foto !== null;
        $json['analisa_ulang_setelah_konfirmasi'] = true;

        $analisaBaru = Stage2Analisa::create([
            'chat_sesi_id' => $sesi->id,
            'user_id' => $sesi->user_id,
            'nama_makanan' => $analisa->nama_makanan,
            'porsi_orang' => $analisa->porsi_orang,
            'json_mentah' => $json,
            'nama_model' => $this->ai->namaModel('pertama'),
            'versi_prompt' => config('cupi.versi_prompt'),
        ]);
        $this->sesiService->ingatAnalisaTerakhir($sesi, $analisaBaru);

        return $analisaBaru;
    }

    private function jalankanAnalisa(ChatSesi $sesi, ?string $koreksi): JsonResponse
    {
        $hasil = $this->ai->analisaPertama($sesi->input, $koreksi);

        if ($hasil === null) {
            $saran = 'Coba lagi beberapa saat lagi. Jika tetap gagal, mulai sesi baru dengan foto yang lebih terang dan jelas atau nama makanan yang lebih lengkap.';
            if ($this->ai->sedangSibuk()) {
                $saran = 'Sistem analisis sedang ramai. Tunggu 1-2 menit lalu tekan Coba lagi.';
            }

            return $this->respon('tidak_bisa_dinilai', 'Sistem belum bisa menganalisis makanan ini.', [
                'bisa_coba_lagi' => true,
                'saran' => $saran,
            ]);
        }

        if ($hasil['bisa_dinilai'] === false) {
            return $this->respon('tidak_bisa_dinilai', 'Makanan belum bisa dinilai.', [
                'bisa_coba_lagi' => true,
                'saran' => $hasil['saran'],
            ]);
        }

        $json = $hasil;
        $json['ada_foto'] = $sesi->input->jalur_foto !== null;
        if ($koreksi !== null) {
            $json['koreksi_pengguna'] = $koreksi;
        }

        $analisa = Stage2Analisa::create([
            'chat_sesi_id' => $sesi->id,
            'user_id' => $sesi->user_id,
            'nama_makanan' => $hasil['nama_makanan'],
            'porsi_orang' => $hasil['porsi_orang'],
            'json_mentah' => $json,
            'nama_model' => $this->ai->namaModel('pertama'),
            'versi_prompt' => config('cupi.versi_prompt'),
        ]);
        $this->sesiService->ingatAnalisaTerakhir($sesi, $analisa);

        $data = $this->sesiService->dataKonfirmasi($sesi, $analisa);
        $data['input'] = $this->sesiService->ringkasanInput($sesi->input);

        return $this->respon('konfirmasi_identitas', 'Periksa identitas makanan dan komponennya.', $data);
    }

    private function responPerLangkah(ChatSesi $sesi): JsonResponse
    {
        $langkah = $this->sesiService->langkah($sesi);
        $input = $this->sesiService->ringkasanInput($sesi->input);

        if ($langkah === 'analisa') {
            return $this->respon('menunggu_analisa', 'Sesi menunggu analisis AI.', [
                'sesi_id' => $sesi->id,
                'langkah' => 'analisa',
                'input' => $input,
            ]);
        }

        if ($langkah === 'konfirmasi_identitas') {
            $data = $this->sesiService->dataKonfirmasi($sesi, $this->sesiService->analisaTerakhir($sesi));
            $data['input'] = $input;

            return $this->respon('konfirmasi_identitas', 'Periksa identitas makanan dan komponennya.', $data);
        }

        if ($langkah === 'pertanyaan') {
            return $this->responPertanyaan($sesi, $this->sesiService->hasilCekKomponen($sesi), $input);
        }

        $data = $this->hasilService->formatDetail($sesi->hasil);
        $data['langkah'] = 'selesai';

        return $this->respon('selesai', 'Hasil akhir sesi ini.', $data);
    }

    private function responPertanyaan(ChatSesi $sesi, array $hasilCek, ?array $input = null): JsonResponse
    {
        $pertanyaan = $this->sesiService->pertanyaanAktif($sesi, $hasilCek);
        $analisa = $this->sesiService->analisaTerakhir($sesi);

        $data = [
            'sesi_id' => $sesi->id,
            'langkah' => 'pertanyaan',
            'nama_makanan' => $analisa->nama_makanan,
            'komponen' => $this->sesiService->dataKonfirmasi($sesi, $analisa)['komponen'],
            'pertanyaan' => $this->sesiService->pertanyaanPublik($pertanyaan),
            'jawaban_tersimpan' => $sesi->jawaban()->exists(),
        ];

        if ($input !== null) {
            $data['input'] = $input;
        }

        return $this->respon('pertanyaan', 'Jawab pertanyaan berikut berdasarkan pengamatanmu.', $data);
    }

    private function periksaJawaban(array $pertanyaan, array $jawaban): ?string
    {
        $nomorValid = [];

        foreach ($pertanyaan as $item) {
            $kunci = (string) $item['nomor'];
            $nomorValid[] = $kunci;

            if (! array_key_exists($kunci, $jawaban)) {
                return 'Semua pertanyaan harus dijawab.';
            }

            $kodeValid = [];
            foreach ($item['opsi'] as $opsi) {
                $kodeValid[] = $opsi['kode'];
            }

            if (! is_string($jawaban[$kunci]) || ! in_array($jawaban[$kunci], $kodeValid, true)) {
                return 'Jawaban untuk pertanyaan nomor '.$kunci.' tidak valid.';
            }
        }

        foreach (array_keys($jawaban) as $kunci) {
            if (! in_array((string) $kunci, $nomorValid, true)) {
                return 'Ada jawaban untuk pertanyaan yang tidak tersedia.';
            }
        }

        return null;
    }

    private function rapikanJawaban(array $pertanyaan, array $jawaban): array
    {
        $hasil = [];

        foreach ($pertanyaan as $item) {
            $kunci = (string) $item['nomor'];
            $hasil[$kunci] = $jawaban[$kunci];
        }

        return $hasil;
    }

    private function responTidakDitemukan(): JsonResponse
    {
        return $this->respon('tidak_ditemukan', 'Sesi tidak ditemukan.', [], 404);
    }

    private function responUrutanSalah(string $langkah): JsonResponse
    {
        return $this->respon('urutan_salah', 'Langkah ini belum bisa atau sudah tidak bisa dilakukan.', ['langkah' => $langkah], 409);
    }
}
