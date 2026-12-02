<?php

return [
    'batas_sesi_per_hari' => 20,

    'maks_koreksi_identitas' => 2,

    'maks_pertanyaan' => 9,

    'maks_ide_olah_ulang' => 3,

    'maks_saran_pemanfaatan' => 3,

    'maks_komponen' => 9,

    'maks_panjang_kalimat' => 600,

    'maks_ukuran_foto_kb' => 5120,

    'menit_panas_perlu_konfirmasi' => 120,

    'suhu_lingkungan_panas' => 32,

    'batas_ruang_lingkungan_panas_menit' => 60,

    'pilihan_waktu' => [
        'dur_1j' => ['menit' => 60, 'teks' => 'kurang dari 1 jam'],
        'dur_3j' => ['menit' => 180, 'teks' => 'selama antara 1 hingga 3 jam'],
        'dur_6j' => ['menit' => 360, 'teks' => 'selama antara 3 hingga 6 jam'],
        'dur_12j' => ['menit' => 720, 'teks' => 'selama antara 6 hingga 12 jam'],
        'dur_1h' => ['menit' => 1440, 'teks' => 'selama antara 12 hingga 24 jam'],
        'dur_3h' => ['menit' => 4320, 'teks' => 'selama antara 1 hingga 3 hari'],
        'dur_7h' => ['menit' => 10080, 'teks' => 'selama antara 3 hingga 7 hari'],
        'dur_2m' => ['menit' => 20160, 'teks' => 'selama antara 1 hingga 2 minggu'],
        'dur_4m' => ['menit' => 40320, 'teks' => 'selama antara 2 hingga 4 minggu'],
        'dur_1b' => ['menit' => 43200, 'teks' => 'lebih dari 1 bulan'],
    ],

    'versi_prompt' => 'v6',

    'foto_disk' => env('FOTO_DISK', 'local'),

    'hari_simpan_foto' => 7,

    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

    'disclaimer' => 'Ini estimasi, bukan vonis keamanan dan bukan pengganti uji laboratorium.',

    'peringatan_patogen' => 'Bakteri patogen dan racun tertentu bisa ada tanpa mengubah bau, warna, atau tekstur makanan. Indera manusia dan AI tidak bisa mendeteksinya. Memanaskan ulang tidak menghilangkan semua racun yang mungkin sudah terbentuk.',

    'teks_risiko_patogen' => 'Batas waktu risiko bakteri patogen sudah terlewati. Ini bukan berarti makanan pasti basi: bakteri patogen biasanya tidak mengubah bau, warna, atau tekstur, jadi tidak bisa dicek dengan indera. Jika tetap ingin dimakan, panaskan sampai benar-benar panas merata, sadari bahwa sebagian racun tidak hilang saat dipanaskan, dan jangan diberikan ke anak kecil, ibu hamil, lansia, atau orang yang sedang sakit.',
];
