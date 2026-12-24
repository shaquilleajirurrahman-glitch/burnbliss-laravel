<?php

/*
|--------------------------------------------------------------------------
| Pengaturan toko Burn & Bliss
|--------------------------------------------------------------------------
| Nilai yang bisa berbeda per lingkungan dibaca dari .env (lihat .env.example).
*/

return [

    'alamat_toko' => 'Jl. Halimun Raya No.2, Setiabudi, Jakarta Selatan',

    'preorder' => [
        // Tanggal ambil/kirim paling cepat H+min_hari dan paling lambat H+maks_hari.
        'min_hari' => 1,
        'maks_hari' => 14,
        // Hari toko tutup (Carbon dayOfWeek: 0 = Minggu ... 6 = Sabtu).
        'hari_libur' => [0],
    ],

    // Isian awal "Kuota harian varian" untuk varian baru di form produk (pcs per tanggal). Nilai sebenarnya
    // disimpan per varian di product_variants.kuota_harian; baris daily_quotas hanya menimpanya untuk tanggal tertentu.
    'kuota_default' => (int) env('BB_KUOTA_DEFAULT', 30),

    'pembayaran' => [
        'bank' => env('BB_BANK_NAMA', 'BCA'),
        'nomor_rekening' => env('BB_BANK_NOREK', '0000000000'),
        'atas_nama' => env('BB_BANK_ATAS_NAMA', 'Burn & Bliss Bakery'),
        'qris_gambar' => 'images/qris.jpg', // relatif terhadap folder public/
    ],

    // Pesanan transfer/QRIS yang belum ada bukti bayarnya dibatalkan otomatis setelah sekian jam
    // (dipicu otomatis oleh request web, atau manual: php artisan pesanan:batalkan-kedaluwarsa).
    'batas_bukti_jam' => (int) env('BB_BATAS_BUKTI_JAM', 24),

    // Pengecekan di atas dipicu otomatis oleh setiap request web (maks. sekali per menit), jadi tidak perlu cron.
    'batal_otomatis_saat_request' => (bool) env('BB_BATAL_OTOMATIS_SAAT_REQUEST', true),

    'bukti_bayar' => [
        // Disk privat (storage/app/private): bukti transfer memuat data rekening pelanggan,
        // jadi hanya bisa dibuka Admin/Koordinator lewat route internal.payments.proof.
        'disk' => 'local',
        'folder' => 'bukti',
        'maks_kb' => 2048,
    ],

];
