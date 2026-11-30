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

    'versi_prompt' => 'v5',

    'foto_disk' => env('FOTO_DISK', 'local'),

    'hari_simpan_foto' => 7,

    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

    'disclaimer' => 'Ini estimasi, bukan vonis keamanan dan bukan pengganti uji laboratorium.',

    'peringatan_patogen' => 'Bakteri patogen dan racun tertentu bisa ada tanpa mengubah bau, warna, atau tekstur makanan. Indera manusia dan AI tidak bisa mendeteksinya. Memanaskan ulang tidak menghilangkan semua racun yang mungkin sudah terbentuk.',

    'teks_risiko_patogen' => 'Batas waktu risiko bakteri patogen sudah terlewati. Ini bukan berarti makanan pasti basi: bakteri patogen biasanya tidak mengubah bau, warna, atau tekstur, jadi tidak bisa dicek dengan indera. Jika tetap ingin dimakan, panaskan sampai benar-benar panas merata, sadari bahwa sebagian racun tidak hilang saat dipanaskan, dan jangan diberikan ke anak kecil, ibu hamil, lansia, atau orang yang sedang sakit.',
];
