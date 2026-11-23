<?php

return [

    'batas_sesi_per_hari' => 20,

    'maks_koreksi_identitas' => 2,

    'maks_pertanyaan' => 9,

    'maks_ide_olah_ulang' => 3,

    'maks_komponen' => 10,

    'maks_ukuran_foto_kb' => 5120,

    'menit_panas_perlu_konfirmasi' => 120,

    'suhu_lingkungan_panas' => 32,

    'batas_suhu_ruang_umum_menit' => 120,

    'batas_ruang_lingkungan_panas_menit' => 60,

    'versi_prompt' => 'v1',

    'foto_disk' => env('FOTO_DISK', 'local'),

    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),

    'disclaimer' => 'Ini estimasi, bukan vonis keamanan dan bukan pengganti uji laboratorium.',

    'peringatan_patogen' => 'Bakteri patogen dan racun tertentu bisa ada tanpa mengubah bau, warna, atau tekstur makanan. Indera manusia dan AI tidak bisa mendeteksinya. Memanaskan ulang tidak menghilangkan semua racun yang mungkin sudah terbentuk.',

    'teks_keputusan' => 'Sebelum melanjutkan, sebagian komponen sudah melewati batas waktu simpan. Apakah kamu ingin melanjutkan analisis lebih luas atau menyelesaikan sesi? Bagian yang melewati batas tetap tidak disarankan dimakan.',

];
