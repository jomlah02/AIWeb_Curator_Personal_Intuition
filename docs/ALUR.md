# Alur Aplikasi AIWeb-CuPI

AIWeb-CuPI (Artificial Intelligence Website with Curator Personal Intuition) membantu memperkirakan kondisi makanan dengan menggabungkan analisis AI dan penilaian indera pengguna (disebut **curator**).

> Ini estimasi, bukan vonis keamanan dan bukan pengganti uji laboratorium.

Sistem ini **bukan pendeteksi patogen**. AI maupun indera manusia tidak bisa memastikan ada atau tidaknya bakteri patogen atau racun yang tidak mengubah bau, warna, dan tekstur.

---

## 1. Arsitektur

```text
Browser (React + Vite)  ──HTTP JSON / multipart──►  Laravel 13 (REST API)  ──►  PostgreSQL (Neon)
        │                                                   │
        │ token Sanctum di sessionStorage                   ├──► Storage privat (foto)
        │                                                   └──► Google Gemini (AI pertama & kedua)
```

| Bagian | Tugas |
|---|---|
| `frontend/` | Menampilkan UI, mengirim request, menerima respons. Tidak menyimpan data aplikasi. |
| `backend/` | Autentikasi, validasi, aturan keamanan pangan, pemanggilan AI, penyimpanan data. |
| Database | Semua data persisten: pengguna, sesi, input, hasil AI, jawaban, hasil akhir, aturan. |

## 2. Hubungan frontend dan backend

- Semua request lewat satu modul: `frontend/src/lib/api.js`.
- Alamat API diambil dari `VITE_API_URL` (contoh: `http://localhost:8000/api`).
- Token login disimpan di memori dan `sessionStorage` (hilang saat tab ditutup). Data aplikasi tidak disimpan di browser.
- `localStorage` hanya dipakai Chakra UI untuk mengingat mode terang/gelap.
- Semua respons backend berbentuk:

```json
{ "status": "nama_status", "pesan": "Pesan singkat", "data": {} }
```

## 3. Daftar endpoint

Semua endpoint selain register dan login memerlukan header `Authorization: Bearer <token>`.

| Method | Endpoint | Fungsi |
|---|---|---|
| POST | `/api/register` | Membuat akun dan mengembalikan token |
| POST | `/api/login` | Login dan mengembalikan token |
| POST | `/api/logout` | Mencabut token aktif |
| GET | `/api/user` | Data pengguna yang sedang login |
| GET | `/api/opsi` | Daftar kode dan label dari `opsi_atribut` |
| GET | `/api/sesi` | Sesi yang masih berjalan (untuk melanjutkan setelah refresh) |
| POST | `/api/sesi` | Membuat sesi dan menyimpan input + foto |
| GET | `/api/sesi/{sesi}` | Melanjutkan sesi sesuai langkah terakhir |
| DELETE | `/api/sesi/{sesi}?hapus_hasil=true` | Menghapus sesi, data turunannya, dan foto |
| POST | `/api/sesi/{sesi}/analisa` | AI pertama |
| POST | `/api/sesi/{sesi}/koreksi-identitas` | Koreksi nama makanan (maksimal 2 kali) |
| POST | `/api/sesi/{sesi}/konfirmasi` | Konfirmasi komponen dan pemeriksaan aturan |
| POST | `/api/sesi/{sesi}/keputusan` | `lanjut` atau `selesai` jika sebagian komponen melewati batas |
| POST | `/api/sesi/{sesi}/jawaban` | Jawaban curator, AI kedua, dan hasil akhir |
| GET | `/api/hasil` | Daftar hasil tersimpan |
| GET | `/api/hasil/{id}` | Detail hasil |
| PATCH | `/api/hasil/{id}/pengingat` | Mengatur pengingat (`null` atau waktu mendatang) |
| DELETE | `/api/hasil/{id}` | Menghapus hasil |

Kode HTTP: 200 berhasil, 201 data dibuat, 401 belum login, 404 data tidak ada atau bukan milik pengguna, 409 urutan langkah salah, 422 validasi gagal, 429 batas harian.

## 4. Autentikasi

1. Pengguna daftar atau login di halaman `AuthPage`.
2. Backend (`AuthController`) membuat **Sanctum Personal Access Token**.
3. Frontend menyimpan token di `sessionStorage` dan mengirimnya di setiap request.
4. Jika backend membalas 401, token dihapus dan pengguna kembali ke halaman login.
5. Logout memanggil `/api/logout` sehingga token dicabut di database.

## 5. Alur satu sesi analisis

```text
Input + foto ─► AI pertama ─► Konfirmasi identitas (koreksi ≤ 2x)
   ─► Pemeriksaan aturan ─┬─ semua melewati batas ─► ditolak_aturan (sesi + foto dihapus)
                          ├─ sebagian melewati ─► dialog keputusan ─► lanjut / selesai
                          └─ tidak ada ─► Pertanyaan indera ─► AI kedua ─► Hasil akhir
```

Tabel `chat_sesi` hanya punya kolom `status`. Langkah (`langkah`) dihitung dari data yang sudah ada:

| Kondisi data | `langkah` |
|---|---|
| status `selesai` | `selesai` |
| status `menunggu_keputusan` | `keputusan` |
| belum ada baris `stage2_analisa` | `analisa` |
| analisa terakhir belum punya `komponen_makanan` | `konfirmasi_identitas` |
| sudah ada komponen, belum ada hasil | `pertanyaan` |

Setiap endpoint memeriksa langkah ini. Jika langkah tidak sesuai, backend membalas **409**.

### 5.1 Upload foto (Stage 1)

- Dikirim sebagai `multipart/form-data` dengan field `foto`.
- Format JPG, PNG, atau WEBP, maksimal 5120 KB. Frontend mengecilkan foto (maks 1600 px) sebelum dikirim.
- Foto disimpan dengan Laravel Storage di disk privat (`FOTO_DISK`, default `local` = `storage/app/private`). Jalurnya disimpan di `stage1_input.jalur_foto`. Foto tidak bisa diakses publik.
- Pengguna wajib menyetujui foto dikirim ke Google Gemini (`setuju_kirim_foto_ke_ai`).
- Batas 20 sesi per pengguna per hari (dihitung dengan RateLimiter, tetap terhitung walau sesinya dihapus).
- Suhu `panas` lebih dari 120 menit: backend meminta konfirmasi (`butuh_konfirmasi_panas`). Jika makanan tidak terus dijaga di atas 60°C, suhu disimpan sebagai `ruang` dan keterangan ditambahkan ke `detail_tambahan`.
- Informasi opsional (nama makanan, catatan, waktu di luar sebelum masuk kulkas) hanya menjadi konteks AI. Satu-satunya informasi opsional yang dipakai aturan adalah `suhu_angka`, dan hanya untuk membuat batas **lebih ketat** (lihat 7).

### 5.2 AI pertama (Stage 2)

- `AiService::analisaPertama` menyusun prompt dan mengirim foto ke Gemini (`AI_PERTAMA_*`).
- Gemini diminta membalas JSON dengan skema tetap. Kode komponen dibatasi dengan `enum` dari `opsi_atribut`.
- `ValidasiAiService` memeriksa JSON sebelum disimpan. Jika tidak valid, dicoba **satu kali lagi**. Jika dua percobaan gagal, backend membalas `tidak_bisa_dinilai` dengan `bisa_coba_lagi: true` dan sesi tetap ada.
- Hasil disimpan di `stage2_analisa.json_mentah` (identitas, komponen, kondisi visual, pertanyaan beserta sinyal tersembunyi).
- Koreksi identitas membuat **baris baru** di `stage2_analisa` dengan `koreksi_pengguna`. Baris lama tidak dihapus.

### 5.3 Konfirmasi dan pemeriksaan aturan (Stage 3)

- Jumlah, urutan, dan nama komponen harus sama dengan hasil AI terakhir. Pengguna boleh mengubah kondisi dan teknik.
- Semua kode harus ada di `opsi_atribut`.
- `AturanService` menghitung `hasil_cek` di backend (lihat bagian 7). Frontend tidak pernah menentukan hasil aturan.

### 5.4 Pertanyaan curator (Stage 4)

- Pertanyaan dibuat oleh AI pertama, lalu disaring backend:
  - maksimal 9 pertanyaan;
  - pertanyaan yang menyuruh mencicipi dibuang;
  - jika jamur terlihat, pertanyaan penciuman dibuang;
  - komponen yang melewati batas tidak mendapat pertanyaan;
  - setiap pertanyaan selalu punya opsi `tidak_yakin`;
  - `bahaya_diukur` selalu `pembusukan`.
- `sinyal` dan `alasan` tidak pernah dikirim ke frontend.
- Jawaban disimpan sekali di `stage3_jawaban`. Jika AI kedua gagal, jawaban tersimpan dipakai lagi tanpa membuat data ganda.

### 5.5 AI kedua dan hasil akhir (Stage 5 dan 6)

Backend menghitung estimasi lebih dulu, lalu AI kedua hanya membantu menyusun teks. Ada 4 tingkat, dari yang paling hati-hati:

| Kode | Label | Kapan |
|---|---|---|
| `melewati_batas_waktu_simpan` | Melewati batas waktu simpan | Ada komponen `melewati_batas` (seluruh hidangan dianggap bermasalah) |
| `tidak_disarankan_dimakan` | Tidak disarankan dimakan | Jawaban curator atau foto menunjukkan pembusukan/jamur |
| `perlu_waspada` | Perlu waspada | Ada `tanpa_aturan`, jawaban `tidak_yakin`/`waspada`, tidak ada pertanyaan, atau ada ketidaksesuaian data |
| `tidak_ditemukan_tanda_bahaya` | Tidak ditemukan tanda bahaya dari informasi yang diberikan | Semua lolos dan tidak ada tanda pembusukan |

- Hasil akhir = tingkat **paling hati-hati** dari aturan, curator, foto, dan saran AI kedua. AI tidak bisa menaikkan hasil.
- Ide olah ulang (maks 3) hanya untuk `perlu_waspada` dan `tidak_ditemukan_tanda_bahaya`.
- Saran donasi hanya jika `tidak_ditemukan_tanda_bahaya` dan porsi lebih dari 1 orang.
- Kalimat dari AI yang memakai kata "aman", "pasti aman", "pasti basi", atau "pasti layak" dibuang.
- ID sumber dari AI yang tidak ada di `sumber_referensi` dibuang.
- Hasil disimpan di `hasil_akhir` (`estimasi_kondisi` berisi kode, `json_hasil` berisi rincian).

## 6. Penghapusan

- `DELETE /api/sesi/{sesi}` menghapus sesi, semua baris turunannya (cascade), dan file foto.
- Default `hapus_hasil=false`: hasil tetap ada dan `hasil_akhir.chat_sesi_id` menjadi `NULL`.
- Jika semua komponen melewati batas, atau pengguna memilih `selesai` di dialog keputusan, sesi dan foto langsung dihapus.
- Di halaman Kulkas saya, tombol Hapus memanggil `DELETE /api/sesi/{id}?hapus_hasil=true` jika sesinya masih ada (agar foto ikut terhapus), atau `DELETE /api/hasil/{id}` jika tidak.

## 7. Aturan batas waktu dan sumbernya

Algoritma `hasil_cek` (disetujui pemilik proyek):

1. Cari baris `aturan_komponen` dengan `nama`, `kondisi`, `teknik`, dan `suhu` yang sama.
2. Jika tidak ada (selalu terjadi untuk `freezer` dan `panas`), pakai baris `aturan_global_suhu` untuk suhu tersebut.
3. Jika `batas_menit` kosong (`NULL`), hasilnya `tanpa_aturan`.
4. Jika suhu `ruang`, `suhu_angka` di atas 32°C, dan batasnya aturan makanan mudah rusak (paling lama 120 menit), batas diperketat menjadi 60 menit. Makanan yang batasnya lebih panjang, misalnya kue kering, tidak ikut diperketat.
5. `waktu_menit > batas_menit` berarti `melewati_batas`, selain itu `lolos`.

Nama komponen (`opsi_atribut` jenis `nama`) hanya berisi **jenis bahan**: `nasi`, `mi`, `bihun`, `bubur`, `roti`, `kue`, `telur`, `ikan`, `ayam`, `daging_sapi`, `udang`, `cumi`, `tahu`, `tempe`, `sayur`, `buah`, `kuah`, `santan`, `sambal`, `susu_olahan`, `lainnya`. Kering atau basah diisi di `kondisi`, cara masak di `teknik`. Contoh: nastar = `kue` + `kering` + `panggang`; ayam mentah = `ayam` + `tanpa_teknik`.

Data dari seeder:

| Aturan | Batas | Sumber |
|---|---|---|
| Global `ruang` | 120 menit (60 menit jika di atas 32°C) | USDA FSIS, Leftovers and Food Safety |
| Global `dingin` | 4320 menit (3 hari, batas bawah dari 3–4 hari) | USDA FSIS, Leftovers and Food Safety |
| Global `freezer` | tidak ada batas (`NULL`) | USDA FSIS: makanan beku tidak punya batas waktu, hanya mutu yang turun |
| Global `panas` | tidak ada batas (`NULL`) | USDA FSIS: jaga pada 60°C atau lebih |
| `nasi` dan `bubur`, semua kondisi dan teknik, `dingin` | 1440 menit (24 jam) | Food Standards Scotland, Rice |
| `telur` + `rebus`, semua kondisi, `dingin` | 10080 menit (1 minggu) | FoodSafety.gov, Cold Food Storage Chart |
| `ayam`, `daging_sapi`, `ikan`, `cumi` + `tanpa_teknik`, `dingin` | 1440 menit (1 hari) | FoodSafety.gov, Cold Food Storage Chart |
| `udang` + `tanpa_teknik`, `dingin` | 4320 menit (3 hari) | FoodSafety.gov, Cold Food Storage Chart |
| `telur` + `tanpa_teknik`, `dingin` | 2880 menit (2 hari) | FoodSafety.gov, Cold Food Storage Chart |
| `kue` + `kering` + `panggang`, `ruang` dan `dingin` | 86400 menit (2 bulan) | USDA FoodKeeper |
| `roti` + `kering` + `panggang`, `ruang` | 4320 menit (3 hari) | USDA FoodKeeper |

Jika sumber memberi rentang, sistem memakai angka terkecil. Jika satu bahan punya beberapa angka (daging giling 1–2 hari, potongan utuh 3–5 hari), sistem memakai yang paling hati-hati.

Sumber referensi (tanggal akses 2026-11-28, status `draf`):

1. USDA FSIS, *Leftovers and Food Safety*: https://www.fsis.usda.gov/food-safety/safe-food-handling-and-preparation/food-safety-basics/leftovers-and-food-safety
2. FoodSafety.gov, *Cold Food Storage Chart*: https://www.foodsafety.gov/food-safety-charts/cold-food-storage-charts
3. Food Standards Scotland, *Food storage: Rice*: https://www.foodstandards.gov.scot/consumers/food-safety/at-home/rice
4. WHO, *Five Keys to Safer Food*: https://www.who.int/publications/i/item/five-keys-to-safer-food---poster
5. FoodSafety.gov (USDA FSIS), *FoodKeeper App*: https://www.foodsafety.gov/keep-food-safe/foodkeeper-app

## 8. Keterbatasan yang perlu diketahui

- **Aturan belum direview ahli.** Semua sumber berstatus `draf`. Angka di atas adalah ringkasan pedoman konsumen, bukan standar ilmiah universal untuk setiap kombinasi makanan.
- **Regulasi nasional belum masuk.** Teks Permenkes 1096/MENKES/PER/VI/2011 (Higiene Sanitasi Jasaboga) dan pedoman BPOM tidak bisa dibaca otomatis saat pengerjaan. Pernyataan BPOM yang ditemukan (batas 4 jam setelah dimasak) lebih longgar dari aturan 2 jam yang dipakai, sehingga tidak mengubah batas.
- **Kue basah tetap ikut batas suhu ruang 2 jam.** FoodKeeper memberi angka untuk kue panggang ala barat, bukan kue basah Indonesia yang sering memakai santan atau dikukus. Karena tidak ada sumber yang cocok, kue basah memakai aturan makanan mudah rusak.
- **Beberapa angka FoodKeeper tidak dipakai** karena tidak lebih hati-hati dari aturan umum atau tidak cocok dengan makanan Indonesia: tahu kemasan 1 minggu, nasi matang 4–6 hari (lebih longgar dari Food Standards Scotland), dan santan kaleng setelah dibuka 4 hari.
- **Angka FoodKeeper sebagian berkaitan dengan mutu**, bukan hanya keamanan. FoodKeeper sendiri menyebutnya pedoman, bukan aturan pasti.
- **Aturan `nasi` diperluas ke `bubur`** karena bubur adalah nasi yang dimasak dengan air. Sumbernya hanya membahas nasi.
- **Info opsional hanya konteks AI**, misalnya lama makanan di luar sebelum masuk kulkas. Aturan backend tidak memakainya.
- **Foto tidak tampil di riwayat** karena tidak ada endpoint untuk membaca foto privat.
- **Pengingat hanya tampil di aplikasi** (Beranda dan Kulkas saya), tidak ada notifikasi push atau email.
- **Gemini sungguhan belum diuji.** Semua pengujian memakai mode `fake`.

## 9. Menjalankan proyek

Prasyarat: PHP 8.4 atau lebih baru (dependensi Composer membutuhkan PHP >= 8.4.1) dengan ekstensi `pdo_pgsql`, `pdo_sqlite`, `fileinfo`, `mbstring`, `openssl`, `curl`; Node.js; Git.

### Backend

```bash
cd backend
cp .env.example .env            # isi DB_URL Neon, APP_KEY, FRONTEND_URL
php artisan key:generate        # jika APP_KEY masih kosong
php artisan serve
```

Seeder **tidak** dijalankan otomatis. Jalankan `php artisan db:seed` hanya setelah memeriksa isi tabel aturan di database.

### Frontend

```bash
cd frontend
cp .env.example .env            # VITE_API_URL=http://localhost:8000/api
npm install
npm run dev
```

Buka `http://localhost:5173`. Nilai `FRONTEND_URL` di backend harus sama dengan alamat ini agar CORS mengizinkan.

## 10. Mode AI

| `.env` | Perilaku |
|---|---|
| `AI_MODE=fake` | Memakai `AiPalsu` (jawaban tetap, tanpa internet). Dipakai untuk pengujian. |
| `AI_MODE=real` | Memakai `GeminiClient`. Isi `AI_PERTAMA_API_KEY`, `AI_PERTAMA_MODEL`, `AI_KEDUA_API_KEY`, `AI_KEDUA_MODEL`. |

`AI_TIMEOUT` mengatur batas waktu request ke Gemini (detik). API key hanya ada di backend dan tidak pernah dikirim ke frontend. Jika PHP di Windows gagal dengan `cURL error 60`, atur `curl.cainfo` di `php.ini` ke file CA bundle. Jangan mematikan verifikasi SSL.

## 11. Pengujian

### Backend (PHPUnit, SQLite di memori)

```bash
cd backend
php artisan test
```

`phpunit.xml` memaksa `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `DB_URL=` kosong, dan `AI_MODE=fake`, sehingga pengujian tidak pernah menyentuh Neon atau Gemini. Tes `KonfigurasiPengujianTest` memastikan hal ini.

### Uji end-to-end lokal tanpa Neon

Buat file `backend/.env.e2e` (jangan di-commit) dengan `APP_ENV=e2e`, `APP_KEY` baru, `DB_CONNECTION=sqlite`, `DB_DATABASE=<path absolut>/database/e2e.sqlite`, `AI_MODE=fake`, dan `FRONTEND_URL=http://localhost:5173`. Lalu:

```powershell
$env:APP_ENV = 'e2e'
php artisan migrate --force
php artisan db:seed --force
php artisan serve
```

Saat `APP_ENV=e2e`, Laravel hanya membaca `.env.e2e`, jadi `DB_URL` Neon di `.env` tidak terbaca.

### Frontend

```bash
cd frontend
npm run lint
npm run build
```
