<?php

namespace Tests\Feature;

use App\Models\ChatSesi;
use App\Models\HasilAkhir;
use App\Models\Stage1Input;
use App\Models\Stage2Analisa;
use App\Models\Stage3Jawaban;
use App\Services\Ai\AiPalsu;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SesiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Storage::fake('local');
    }

    public function test_upload_foto_berhasil_dan_disimpan_privat(): void
    {
        [$user, $token] = $this->buatPengguna();

        $respon = $this->denganToken($token)->post('/api/sesi', $this->dataInput([
            'detail_tambahan' => 'Sisa makan siang',
        ]));

        $respon->assertStatus(201)
            ->assertJsonPath('status', 'sesi_dibuat')
            ->assertJsonPath('data.langkah', 'analisa');

        $input = Stage1Input::first();
        $this->assertSame($user->id, $input->user_id);
        $this->assertStringStartsWith('foto-sesi/', $input->jalur_foto);
        Storage::disk('local')->assertExists($input->jalur_foto);
        $this->assertSame('berjalan', ChatSesi::first()->status);
    }

    public function test_format_foto_tidak_valid_ditolak(): void
    {
        [$user, $token] = $this->buatPengguna();

        $this->denganToken($token)->post('/api/sesi', $this->dataInput([
            'foto' => UploadedFile::fake()->create('dokumen.pdf', 50, 'application/pdf'),
        ]))->assertStatus(422)->assertJsonPath('status', 'validasi_gagal');

        $this->assertSame(0, ChatSesi::count());
    }

    public function test_batas_ukuran_foto_diterapkan(): void
    {
        [$user, $token] = $this->buatPengguna();

        $this->denganToken($token)->post('/api/sesi', $this->dataInput([
            'foto' => UploadedFile::fake()->create('besar.jpg', 6000, 'image/jpeg'),
        ]))->assertStatus(422)->assertJsonPath('pesan', 'Ukuran foto maksimal 5 MB.');
    }

    public function test_persetujuan_kirim_foto_wajib(): void
    {
        [$user, $token] = $this->buatPengguna();

        $this->denganToken($token)->post('/api/sesi', $this->dataInput([
            'setuju_kirim_foto_ke_ai' => '0',
        ]))->assertStatus(422);
    }

    public function test_boleh_tanpa_foto_jika_nama_makanan_diisi(): void
    {
        [$user, $token] = $this->buatPengguna();

        $data = $this->dataInput(['nama_makanan' => 'Shiobak']);
        unset($data['foto'], $data['setuju_kirim_foto_ke_ai']);

        $respon = $this->denganToken($token)->post('/api/sesi', $data);
        $respon->assertStatus(201)
            ->assertJsonPath('data.input.ada_foto', false)
            ->assertJsonPath('data.input.nama_makanan', 'Shiobak');

        $this->assertNull(Stage1Input::first()->jalur_foto);

        $this->denganToken($token)->postJson('/api/sesi/'.$respon->json('data.sesi_id').'/analisa')
            ->assertOk()
            ->assertJsonPath('data.nama_makanan', 'Shiobak')
            ->assertJsonCount(1, 'data.komponen')
            ->assertJsonPath('data.komponen.0.nama', 'daging_babi');
    }

    public function test_boleh_foto_saja_tanpa_nama_makanan(): void
    {
        [$user, $token] = $this->buatPengguna();

        $this->denganToken($token)->post('/api/sesi', $this->dataInput())
            ->assertStatus(201)
            ->assertJsonPath('data.input.ada_foto', true);
    }

    public function test_foto_dan_nama_makanan_kosong_ditolak(): void
    {
        [$user, $token] = $this->buatPengguna();

        $data = $this->dataInput();
        unset($data['foto']);

        $this->denganToken($token)->post('/api/sesi', $data)
            ->assertStatus(422)
            ->assertJsonPath('pesan', 'Isi salah satu: foto makanan atau nama makanan.');

        $this->assertSame(0, ChatSesi::count());
    }

    public function test_koreksi_identitas_mengganti_komponen(): void
    {
        [$user, $token] = $this->buatPengguna();
        $sesiId = $this->buatSesi($token);
        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/analisa')
            ->assertJsonPath('data.komponen.1.nama', 'ayam');

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/koreksi-identitas', ['nama_makanan' => 'shiobak potong'])
            ->assertOk()
            ->assertJsonCount(1, 'data.komponen')
            ->assertJsonPath('data.komponen.0.nama', 'daging_babi');
    }

    public function test_batas_dua_puluh_sesi_per_hari(): void
    {
        [$user, $token] = $this->buatPengguna();

        for ($i = 0; $i < 20; $i++) {
            $this->buatSesi($token);
        }

        $this->denganToken($token)->post('/api/sesi', $this->dataInput())
            ->assertStatus(429)
            ->assertJsonPath('status', 'batas_harian');
    }

    public function test_konfirmasi_panas_diterapkan(): void
    {
        [$user, $token] = $this->buatPengguna();

        $this->denganToken($token)->post('/api/sesi', $this->dataInput([
            'suhu' => 'panas',
            'waktu_menit' => 180,
        ]))->assertStatus(422)->assertJsonPath('status', 'butuh_konfirmasi_panas');

        $idTidakDijaga = $this->buatSesi($token, ['suhu' => 'panas', 'waktu_menit' => 180, 'panas_terus_terjaga' => '0']);
        $inputTidakDijaga = Stage1Input::where('chat_sesi_id', $idTidakDijaga)->first();
        $this->assertSame('ruang', $inputTidakDijaga->suhu);
        $this->assertStringContainsString('60°C', $inputTidakDijaga->detail_tambahan);

        $idDijaga = $this->buatSesi($token, ['suhu' => 'panas', 'waktu_menit' => 180, 'panas_terus_terjaga' => '1']);
        $this->assertSame('panas', Stage1Input::where('chat_sesi_id', $idDijaga)->first()->suhu);

        $idSingkat = $this->buatSesi($token, ['suhu' => 'panas', 'waktu_menit' => 90]);
        $this->assertSame('panas', Stage1Input::where('chat_sesi_id', $idSingkat)->first()->suhu);
    }

    public function test_analisis_ai_palsu_berhasil(): void
    {
        [$user, $token] = $this->buatPengguna();
        $sesiId = $this->buatSesi($token);

        $respon = $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/analisa');

        $respon->assertOk()
            ->assertJsonPath('status', 'konfirmasi_identitas')
            ->assertJsonPath('data.porsi_orang', 2)
            ->assertJsonPath('data.komponen.0.nama', 'nasi')
            ->assertJsonPath('data.sisa_koreksi', 2)
            ->assertJsonStructure(['data' => ['nama_makanan', 'porsi_orang', 'komponen', 'ketidaksesuaian_data']]);

        $analisa = Stage2Analisa::first();
        $this->assertSame('ai-palsu', $analisa->nama_model);
        $this->assertSame('v3', $analisa->versi_prompt);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/analisa')->assertStatus(409);
    }

    public function test_sistem_ai_sibuk_tidak_dicoba_ulang(): void
    {
        config([
            'ai.mode' => 'real',
            'ai.pertama.api_key' => 'kunci-uji',
            'ai.pertama.model' => 'model-uji',
        ]);
        Http::fake([
            '*' => Http::response(['error' => ['message' => 'high demand']], 503),
        ]);

        [$user, $token] = $this->buatPengguna();
        $sesiId = $this->buatSesi($token);

        $respon = $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/analisa');

        $respon->assertOk()
            ->assertJsonPath('status', 'tidak_bisa_dinilai')
            ->assertJsonPath('data.bisa_coba_lagi', true);
        $this->assertStringContainsString('sedang ramai', $respon->json('data.saran'));
        Http::assertSentCount(1);
    }

    public function test_ai_gagal_dua_kali_mengembalikan_tidak_bisa_dinilai(): void
    {
        $this->app->instance(AiPalsu::class, new class extends AiPalsu
        {
            public function analisaPertama(Stage1Input $input, ?string $koreksi): ?array
            {
                return ['jawaban' => 'tidak sesuai skema'];
            }
        });

        [$user, $token] = $this->buatPengguna();
        $sesiId = $this->buatSesi($token);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/analisa')
            ->assertOk()
            ->assertJsonPath('status', 'tidak_bisa_dinilai')
            ->assertJsonPath('data.bisa_coba_lagi', true);

        $this->assertSame(0, Stage2Analisa::count());
        $this->assertNotNull(ChatSesi::find($sesiId));
    }

    public function test_koreksi_identitas_maksimal_dua_kali(): void
    {
        [$user, $token] = $this->buatPengguna();
        $sesiId = $this->buatSesi($token);
        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/analisa')->assertOk();

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/koreksi-identitas', ['nama_makanan' => 'Nasi uduk'])
            ->assertOk()
            ->assertJsonPath('data.nama_makanan', 'Nasi uduk')
            ->assertJsonPath('data.sisa_koreksi', 1);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/koreksi-identitas', ['nama_makanan' => 'Nasi kuning'])
            ->assertOk()
            ->assertJsonPath('data.sisa_koreksi', 0);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/koreksi-identitas', ['nama_makanan' => 'Nasi liwet'])
            ->assertStatus(422)
            ->assertJsonPath('status', 'batas_koreksi');

        $this->assertSame(3, Stage2Analisa::count());
        $terakhir = Stage2Analisa::orderByDesc('id')->first();
        $this->assertSame('Nasi kuning', $terakhir->json_mentah['koreksi_pengguna']);
    }

    public function test_konfirmasi_komponen_berhasil_dan_pertanyaan_tanpa_sinyal(): void
    {
        [$user, $token] = $this->buatPengguna();
        [$sesiId, $pertanyaan] = $this->sampaiPertanyaan($token);

        $this->assertCount(6, $pertanyaan);
        $this->assertLessThanOrEqual(9, count($pertanyaan));

        foreach ($pertanyaan as $item) {
            $this->assertArrayNotHasKey('alasan', $item);
            $kode = [];
            foreach ($item['opsi'] as $opsi) {
                $this->assertArrayNotHasKey('sinyal', $opsi);
                $kode[] = $opsi['kode'];
            }
            $this->assertContains('tidak_yakin', $kode);
        }

        $this->assertDatabaseHas('komponen_makanan', ['chat_sesi_id' => $sesiId, 'nama' => 'nasi', 'hasil_cek' => 'lolos']);
    }

    public function test_konfirmasi_menolak_komponen_yang_tidak_sesuai(): void
    {
        [$user, $token] = $this->buatPengguna();
        $sesiId = $this->buatSesi($token);
        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/analisa')->assertOk();

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/konfirmasi', [
            'komponen' => [['nama' => 'nasi', 'kondisi' => 'basah', 'teknik' => 'kukus']],
        ])->assertStatus(422)->assertJsonPath('status', 'komponen_tidak_sesuai');

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/konfirmasi', [
            'komponen' => array_reverse($this->komponenPalsu()),
        ])->assertStatus(422)->assertJsonPath('status', 'komponen_tidak_sesuai');

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/konfirmasi', [
            'komponen' => [
                ['nama' => 'nasi', 'kondisi' => 'lembek', 'teknik' => 'kukus'],
                ['nama' => 'ayam', 'kondisi' => 'berminyak', 'teknik' => 'goreng'],
            ],
        ])->assertStatus(422)->assertJsonPath('status', 'atribut_tidak_valid');
    }

    public function test_semua_komponen_melewati_batas_ditolak_dan_sesi_dihapus(): void
    {
        [$user, $token] = $this->buatPengguna();
        $sesiId = $this->buatSesi($token, ['waktu_menit' => 200]);
        $jalurFoto = Stage1Input::first()->jalur_foto;

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/analisa')->assertOk();

        $respon = $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/konfirmasi', [
            'komponen' => $this->komponenPalsu(),
        ]);

        $respon->assertOk()
            ->assertJsonPath('status', 'ditolak_aturan')
            ->assertJsonCount(2, 'data.komponen_melewati_batas')
            ->assertJsonPath('data.komponen_melewati_batas.0.batas_menit', 120);

        $this->assertNull(ChatSesi::find($sesiId));
        $this->assertSame(0, Stage2Analisa::count());
        Storage::disk('local')->assertMissing($jalurFoto);
    }

    public function test_suhu_sekitar_di_atas_32_memperketat_batas_suhu_ruang(): void
    {
        [$user, $token] = $this->buatPengguna();
        $sesiId = $this->buatSesi($token, ['waktu_menit' => 90, 'suhu_angka' => '35']);
        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/analisa')->assertOk();

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/konfirmasi', [
            'komponen' => $this->komponenPalsu(),
        ])->assertOk()
            ->assertJsonPath('status', 'ditolak_aturan')
            ->assertJsonPath('data.komponen_melewati_batas.0.batas_menit', 60);
    }

    public function test_komponen_melewati_batas_tidak_mendapat_pertanyaan(): void
    {
        [$user, $token] = $this->buatPengguna();
        $sesiId = $this->buatSesi($token, ['suhu' => 'dingin', 'waktu_menit' => 2000]);
        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/analisa')->assertOk();

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/konfirmasi', [
            'komponen' => $this->komponenPalsu(),
        ])->assertOk()
            ->assertJsonPath('status', 'menunggu_keputusan')
            ->assertJsonCount(1, 'data.komponen_melewati_batas')
            ->assertJsonPath('data.komponen_melewati_batas.0.nama', 'nasi')
            ->assertJsonPath('data.komponen_melewati_batas.0.batas_menit', 1440);

        $this->assertSame('menunggu_keputusan', ChatSesi::find($sesiId)->status);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', ['jawaban' => []])->assertStatus(409);

        $respon = $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/keputusan', ['pilihan' => 'lanjut']);
        $respon->assertOk()->assertJsonPath('status', 'pertanyaan');

        foreach ($respon->json('data.pertanyaan') as $item) {
            $this->assertSame(1, $item['komponen_ke']);
        }

        $hasil = $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', [
            'jawaban' => $this->jawabanDenganKode($respon->json('data.pertanyaan'), 'a'),
        ]);

        $hasil->assertOk()
            ->assertJsonPath('status', 'selesai')
            ->assertJsonPath('data.estimasi.kode', 'melewati_batas_waktu_simpan')
            ->assertJsonPath('data.ide_olah_ulang', [])
            ->assertJsonPath('data.saran_donasi', false);
    }

    public function test_keputusan_selesai_menghapus_sesi(): void
    {
        [$user, $token] = $this->buatPengguna();
        $sesiId = $this->buatSesi($token, ['suhu' => 'dingin', 'waktu_menit' => 2000]);
        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/analisa')->assertOk();
        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/konfirmasi', ['komponen' => $this->komponenPalsu()])->assertOk();

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/keputusan', ['pilihan' => 'selesai'])
            ->assertOk()
            ->assertJsonPath('status', 'sesi_selesai');

        $this->assertNull(ChatSesi::find($sesiId));
    }

    public function test_jawaban_tidak_lengkap_ditolak(): void
    {
        [$user, $token] = $this->buatPengguna();
        [$sesiId, $pertanyaan] = $this->sampaiPertanyaan($token);

        $jawaban = $this->jawabanDenganKode($pertanyaan, 'a');
        array_pop($jawaban);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', ['jawaban' => $jawaban])
            ->assertStatus(422)
            ->assertJsonPath('pesan', 'Semua pertanyaan harus dijawab.');

        $this->assertSame(0, Stage3Jawaban::count());
    }

    public function test_jawaban_tidak_valid_ditolak(): void
    {
        [$user, $token] = $this->buatPengguna();
        [$sesiId, $pertanyaan] = $this->sampaiPertanyaan($token);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', [
            'jawaban' => $this->jawabanDenganKode($pertanyaan, 'z'),
        ])->assertStatus(422);

        $jawaban = $this->jawabanDenganKode($pertanyaan, 'a');
        $jawaban['99'] = 'a';

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', ['jawaban' => $jawaban])
            ->assertStatus(422);

        $this->assertSame(0, Stage3Jawaban::count());
    }

    public function test_hasil_akhir_tersimpan(): void
    {
        [$user, $token] = $this->buatPengguna();
        [$sesiId, $pertanyaan] = $this->sampaiPertanyaan($token);

        $respon = $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', [
            'jawaban' => $this->jawabanDenganKode($pertanyaan, 'a'),
        ]);

        $respon->assertOk()
            ->assertJsonPath('status', 'selesai')
            ->assertJsonPath('data.estimasi.kode', 'tidak_ditemukan_tanda_bahaya')
            ->assertJsonPath('data.saran_donasi', true)
            ->assertJsonPath('data.estimasi_sisa_umur.menit', 60)
            ->assertJsonStructure(['data' => [
                'hasil_id', 'estimasi', 'ringkasan_ai', 'perbandingan', 'ketidaksesuaian', 'informasi_gizi',
                'risiko_umum', 'peringatan_patogen', 'estimasi_sisa_umur', 'perbandingan_penyimpanan',
                'rekomendasi_penyimpanan', 'ide_olah_ulang', 'saran_donasi', 'sumber', 'disclaimer',
            ]]);

        $this->assertLessThanOrEqual(3, count($respon->json('data.ide_olah_ulang')));
        $this->assertSame(1, HasilAkhir::count());
        $this->assertSame('selesai', ChatSesi::find($sesiId)->status);
        $this->assertSame(1, Stage3Jawaban::count());

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', [
            'jawaban' => $this->jawabanDenganKode($pertanyaan, 'a'),
        ])->assertStatus(409);
    }

    public function test_jawaban_tidak_yakin_menghasilkan_perlu_waspada(): void
    {
        [$user, $token] = $this->buatPengguna();
        [$sesiId, $pertanyaan] = $this->sampaiPertanyaan($token);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', [
            'jawaban' => $this->jawabanDenganKode($pertanyaan, 'tidak_yakin'),
        ])->assertOk()
            ->assertJsonPath('data.estimasi.kode', 'perlu_waspada')
            ->assertJsonPath('data.saran_donasi', false);
    }

    public function test_jawaban_pembusukan_menghasilkan_tidak_disarankan_dan_tanpa_olah_ulang(): void
    {
        [$user, $token] = $this->buatPengguna();
        [$sesiId, $pertanyaan] = $this->sampaiPertanyaan($token);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', [
            'jawaban' => $this->jawabanDenganKode($pertanyaan, 'b'),
        ])->assertOk()
            ->assertJsonPath('data.estimasi.kode', 'tidak_disarankan_dimakan')
            ->assertJsonPath('data.ide_olah_ulang', [])
            ->assertJsonPath('data.estimasi_sisa_umur.menit', null);
    }

    public function test_ai_kedua_tidak_bisa_menaikkan_estimasi(): void
    {
        $this->app->instance(AiPalsu::class, new class extends AiPalsu
        {
            public function analisaKedua(array $konteks): ?array
            {
                $hasil = parent::analisaKedua($konteks);
                $hasil['saran_estimasi'] = 'tidak_ditemukan_tanda_bahaya';

                return $hasil;
            }
        });

        [$user, $token] = $this->buatPengguna();
        [$sesiId, $pertanyaan] = $this->sampaiPertanyaan($token);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', [
            'jawaban' => $this->jawabanDenganKode($pertanyaan, 'tidak_yakin'),
        ])->assertOk()->assertJsonPath('data.estimasi.kode', 'perlu_waspada');
    }

    public function test_jawaban_tersimpan_dipakai_ulang_saat_ai_kedua_gagal(): void
    {
        $palsu = new class extends AiPalsu
        {
            public bool $gagal = true;

            public function analisaKedua(array $konteks): ?array
            {
                if ($this->gagal) {
                    return null;
                }

                return parent::analisaKedua($konteks);
            }
        };
        $this->app->instance(AiPalsu::class, $palsu);

        [$user, $token] = $this->buatPengguna();
        [$sesiId, $pertanyaan] = $this->sampaiPertanyaan($token);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', [
            'jawaban' => $this->jawabanDenganKode($pertanyaan, 'tidak_yakin'),
        ])->assertOk()
            ->assertJsonPath('status', 'tidak_bisa_dinilai')
            ->assertJsonPath('data.bisa_coba_lagi', true);

        $this->assertSame(1, Stage3Jawaban::count());

        $this->denganToken($token)->getJson('/api/sesi/'.$sesiId)
            ->assertOk()
            ->assertJsonPath('status', 'pertanyaan')
            ->assertJsonPath('data.jawaban_tersimpan', true);

        $palsu->gagal = false;

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', ['jawaban' => []])
            ->assertOk()
            ->assertJsonPath('status', 'selesai')
            ->assertJsonPath('data.estimasi.kode', 'perlu_waspada');

        $this->assertSame(1, Stage3Jawaban::count());
    }

    public function test_tanda_pembusukan_di_foto_menurunkan_estimasi(): void
    {
        $this->app->instance(AiPalsu::class, new class extends AiPalsu
        {
            public function analisaPertama(Stage1Input $input, ?string $koreksi): ?array
            {
                $hasil = parent::analisaPertama($input, $koreksi);
                $hasil['tanda_pembusukan_visual'] = true;

                return $hasil;
            }
        });

        [$user, $token] = $this->buatPengguna();
        [$sesiId, $pertanyaan] = $this->sampaiPertanyaan($token);

        $respon = $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', [
            'jawaban' => $this->jawabanDenganKode($pertanyaan, 'a'),
        ]);

        $respon->assertOk()->assertJsonPath('data.estimasi.kode', 'tidak_disarankan_dimakan');
        $this->assertNotEmpty($respon->json('data.ketidaksesuaian'));
    }

    public function test_resume_sesi_mengikuti_langkah_terakhir(): void
    {
        [$user, $token] = $this->buatPengguna();
        $sesiId = $this->buatSesi($token);

        $this->denganToken($token)->getJson('/api/sesi/'.$sesiId)
            ->assertOk()
            ->assertJsonPath('status', 'menunggu_analisa')
            ->assertJsonPath('data.langkah', 'analisa');

        $this->denganToken($token)->getJson('/api/sesi')
            ->assertOk()
            ->assertJsonPath('data.sesi_id', $sesiId);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/analisa')->assertOk();

        $this->denganToken($token)->getJson('/api/sesi/'.$sesiId)
            ->assertOk()
            ->assertJsonPath('status', 'konfirmasi_identitas')
            ->assertJsonPath('data.komponen.1.nama', 'ayam');

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/konfirmasi', ['komponen' => $this->komponenPalsu()])->assertOk();

        $pertanyaan = $this->denganToken($token)->getJson('/api/sesi/'.$sesiId)
            ->assertOk()
            ->assertJsonPath('status', 'pertanyaan')
            ->assertJsonPath('data.jawaban_tersimpan', false)
            ->json('data.pertanyaan');

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', [
            'jawaban' => $this->jawabanDenganKode($pertanyaan, 'a'),
        ])->assertOk();

        $this->denganToken($token)->getJson('/api/sesi/'.$sesiId)
            ->assertOk()
            ->assertJsonPath('status', 'selesai')
            ->assertJsonPath('data.langkah', 'selesai');

        $this->denganToken($token)->getJson('/api/sesi')
            ->assertOk()
            ->assertJsonPath('status', 'tidak_ada_sesi');
    }

    public function test_urutan_proses_tidak_bisa_dilewati(): void
    {
        [$user, $token] = $this->buatPengguna();
        $sesiId = $this->buatSesi($token);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/konfirmasi', ['komponen' => $this->komponenPalsu()])
            ->assertStatus(409)
            ->assertJsonPath('status', 'urutan_salah');

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', ['jawaban' => []])->assertStatus(409);
        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/keputusan', ['pilihan' => 'lanjut'])->assertStatus(409);
        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/koreksi-identitas', ['nama_makanan' => 'Bubur'])->assertStatus(409);
    }

    public function test_pengguna_tidak_bisa_mengakses_sesi_orang_lain(): void
    {
        [$pemilik, $tokenPemilik] = $this->buatPengguna('pemilik@contoh.test');
        [$lain, $tokenLain] = $this->buatPengguna('lain@contoh.test');
        $sesiId = $this->buatSesi($tokenPemilik);

        $this->denganToken($tokenLain)->getJson('/api/sesi/'.$sesiId)->assertStatus(404);
        $this->denganToken($tokenLain)->postJson('/api/sesi/'.$sesiId.'/analisa')->assertStatus(404);
        $this->denganToken($tokenLain)->deleteJson('/api/sesi/'.$sesiId)->assertStatus(404);
        $this->denganToken($tokenLain)->getJson('/api/sesi/bukan-uuid')->assertStatus(404);

        $this->assertNotNull(ChatSesi::find($sesiId));
    }

    public function test_penghapusan_sesi_menghapus_foto_dan_menyimpan_hasil(): void
    {
        [$user, $token] = $this->buatPengguna();
        [$sesiId, $pertanyaan] = $this->sampaiPertanyaan($token);
        $jalurFoto = Stage1Input::first()->jalur_foto;

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', [
            'jawaban' => $this->jawabanDenganKode($pertanyaan, 'a'),
        ])->assertOk();

        $this->denganToken($token)->deleteJson('/api/sesi/'.$sesiId)
            ->assertOk()
            ->assertJsonPath('data.hasil_ikut_dihapus', false);

        Storage::disk('local')->assertMissing($jalurFoto);
        $this->assertNull(ChatSesi::find($sesiId));
        $this->assertSame(0, Stage1Input::count());
        $this->assertNull(HasilAkhir::first()->chat_sesi_id);
    }

    public function test_penghapusan_sesi_bisa_ikut_menghapus_hasil(): void
    {
        [$user, $token] = $this->buatPengguna();
        [$sesiId, $pertanyaan] = $this->sampaiPertanyaan($token);

        $this->denganToken($token)->postJson('/api/sesi/'.$sesiId.'/jawaban', [
            'jawaban' => $this->jawabanDenganKode($pertanyaan, 'a'),
        ])->assertOk();

        $this->denganToken($token)->deleteJson('/api/sesi/'.$sesiId.'?hapus_hasil=true')
            ->assertOk()
            ->assertJsonPath('data.hasil_ikut_dihapus', true);

        $this->assertSame(0, HasilAkhir::count());
    }

    public function test_opsi_atribut_tersedia(): void
    {
        [$user, $token] = $this->buatPengguna();

        $this->denganToken($token)->getJson('/api/opsi')
            ->assertOk()
            ->assertJsonCount(5, 'data.kondisi')
            ->assertJsonCount(7, 'data.teknik')
            ->assertJsonCount(4, 'data.suhu')
            ->assertJsonCount(26, 'data.nama');
    }
}
