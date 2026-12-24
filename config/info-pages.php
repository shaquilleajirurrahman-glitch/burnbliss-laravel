<?php

/*
|--------------------------------------------------------------------------
| Halaman info & legal (/info/{slug})
|--------------------------------------------------------------------------
| Isi mengikuti frame desain final. Tiap halaman: label kecil, judul, tanggal pembaruan, dan bagian
| berisi judul + paragraf. Ubah isinya di sini; tanggal "diperbarui" ikut tampil di halaman.
*/

return [

    'faq' => [
        'judul' => 'Pertanyaan Umum (FAQ)',
        'label' => 'Bantuan',
        'diperbarui' => '21 Desember 2026',
        'bagian' => [
            ['Berapa lama saya harus memesan sebelumnya?', 'Semua pesanan bersifat pre-order. Pilih tanggal ambil atau kirim mulai besok (H+1) sampai 14 hari ke depan. Hari Minggu toko tutup.'],
            ['Kenapa tanggal tertentu tidak bisa dipilih?', 'Kuota produksi harian pada tanggal itu sudah penuh, atau tanggal tersebut hari Minggu. Coba pilih tanggal lain.'],
            ['Bagaimana cara membayar?', 'Transfer bank atau QRIS, lalu unggah bukti di halaman Pembayaran dalam 24 jam. Khusus ambil di toko, kamu juga bisa bayar tunai saat pengambilan.'],
            ['Berapa ongkos kirimnya?', 'Ongkos kirim tidak termasuk dalam total pesanan. Anda membayarnya langsung ke driver saat pesanan tiba.'],
            ['Apakah saya harus login untuk memesan?', 'Login bersifat opsional untuk menjelajah dan memesan. Kupon hanya bisa dipakai setelah login. Harga paket bundling berlaku untuk semua pengunjung.'],
            ['Bisakah kupon dipakai bersama paket bundling?', 'Tidak. Kupon tidak digabung dengan paket. Jika keranjang berisi paket dan produk biasa, kupon hanya berlaku untuk produk biasa.'],
        ],
    ],

    'hubungi-kami' => [
        'judul' => 'Hubungi Kami',
        'label' => 'Bantuan',
        'diperbarui' => '21 Desember 2026',
        'bagian' => [
            ['1. WhatsApp', 'Cara tercepat menghubungi kami: WhatsApp +62 812-8890-2026. Sebutkan nomor pesanan (contoh BB-1048) agar kami bisa membantu lebih cepat.'],
            ['2. Alamat dapur', 'Dapur Burn & Bliss, Jl. Halimun Raya No. 2, Guntur, Setiabudi, Jakarta Selatan 12980.'],
            ['3. Jam layanan', 'Senin–Jumat 09.00–18.00 dan Sabtu 10.00–16.00. Hari Minggu toko tutup.'],
            ['4. Kendala pembayaran', 'Jika bukti transfer ditolak atau batas 24 jam terlewat, hubungi kami lewat WhatsApp dengan menyebut nomor pesanan.'],
            ['5. Pesanan dalam jumlah besar', 'Untuk acara atau pesanan dalam jumlah besar, hubungi kami lebih awal agar kuota produksi dapat disiapkan.'],
            ['6. Kritik dan saran', 'Kami senang mendengar masukan Anda. Kirim lewat WhatsApp atau sampaikan langsung saat mengambil pesanan.'],
        ],
    ],

    'info-pengiriman' => [
        'judul' => 'Info Pengiriman',
        'label' => 'Bantuan',
        'diperbarui' => '21 Desember 2026',
        'bagian' => [
            ['1. Ambil di toko atau diantar', 'Pilih salah satu saat checkout. Ambil di toko dilakukan di dapur kami pada jam layanan, pengantaran dilakukan ke alamat yang Anda isi.'],
            ['2. Tanggal ambil atau kirim', 'Satu pesanan hanya punya satu tanggal, dipilih mulai H+1 hingga H+14. Hari Minggu toko tutup, jadi tidak ada pengambilan maupun pengantaran.'],
            ['3. Ongkos kirim', 'Ongkos kirim dibayar langsung ke driver dan tidak termasuk dalam total pesanan. Besarnya mengikuti jarak pengantaran.'],
            ['4. Alamat dan nomor telepon', 'Isi alamat selengkap mungkin dan nomor telepon yang aktif. Driver akan menghubungi Anda sebelum pesanan tiba.'],
            ['5. Pengemasan', 'Cheesecake dikemas kokoh dengan ice gel agar tetap dingin selama perjalanan.'],
            ['6. Lacak pesanan', 'Pantau status pesanan di halaman Lacak Pesanan dengan memasukkan kode pesanan Anda.'],
        ],
    ],

    'cara-pemesanan' => [
        'judul' => 'Cara Pemesanan',
        'label' => 'Bantuan',
        'diperbarui' => '21 Desember 2026',
        'bagian' => [
            ['1. Pilih produk', 'Buka Menu, pilih produk, lalu pilih varian (misalnya Slice atau Whole) dan tanggal ambil atau kirim. Paket hemat tersedia di halaman Promo.'],
            ['2. Masukkan ke keranjang', 'Atur jumlah di keranjang. Satu pesanan memakai satu tanggal. Kupon dapat dimasukkan setelah login.'],
            ['3. Checkout', 'Pilih ambil di toko atau diantar, lalu isi nama, nomor telepon, dan alamat jika diantar. Login bersifat opsional.'],
            ['4. Bayar dan unggah bukti', 'Transfer atau QRIS sesuai total, lalu unggah bukti dalam 24 jam. Atau pilih Tunai (ambil di toko) dan bayar saat pengambilan.'],
            ['5. Tunggu verifikasi', 'Tim kami memverifikasi pembayaran. Status berubah dari Menunggu verifikasi menjadi Diproses.'],
            ['6. Ambil atau terima pesanan', 'Saat status Siap diambil / dikirim, ambil di toko atau tunggu driver. Pesanan selesai setelah diterima.'],
        ],
    ],

    'syarat-dan-ketentuan' => [
        'judul' => 'Syarat & Ketentuan',
        'label' => 'Informasi',
        'diperbarui' => '21 Desember 2026',
        'bagian' => [
            ['1. Pemesanan dan pre-order', 'Semua produk dipesan dengan sistem pre-order. Tanggal ambil atau kirim dapat dipilih mulai H+1 hingga H+14. Toko tutup pada hari Minggu, sehingga tanggal Minggu tidak tersedia. Satu pesanan hanya memiliki satu tanggal ambil atau kirim.'],
            ['2. Kuota produksi harian', 'Setiap varian atau produk memiliki kuota produksi harian. Pesanan hanya dapat dibuat selama kuota pada tanggal yang dipilih masih tersedia.'],
            ['3. Pembayaran', 'Pembayaran lewat transfer bank atau QRIS (bukti diunggah paling lambat 24 jam setelah pesanan dibuat), atau tunai saat ambil di toko. Pesanan transfer/QRIS diproses setelah pembayaran diverifikasi oleh tim kami.'],
            ['4. Ambil di toko dan pengantaran', 'Pesanan dapat diambil di toko atau diantar. Ongkos kirim dibayar langsung ke driver dan tidak termasuk dalam total pesanan.'],
            ['5. Kupon dan paket bundling', 'Kupon dapat dilihat semua pengunjung, tetapi hanya bisa dipakai setelah login. Satu kupon per pesanan. Kupon tidak dapat digabung dengan paket bundling; pada keranjang campuran, kupon hanya berlaku untuk produk non-paket. Harga paket bundling berlaku untuk semua pengunjung.'],
            ['6. Pembatalan', 'Pesanan yang belum diverifikasi dapat dibatalkan. Setelah masuk antrean produksi, permintaan pembatalan disampaikan melalui WhatsApp toko dan dikonfirmasi oleh tim kami.'],
        ],
    ],

    'kebijakan-privasi' => [
        'judul' => 'Kebijakan Privasi',
        'label' => 'Informasi',
        'diperbarui' => '21 Desember 2026',
        'bagian' => [
            ['1. Data yang kami kumpulkan', 'Saat mendaftar atau memesan, kami menyimpan nama, email, nomor telepon, alamat pengantaran (jika dipilih), serta riwayat pesanan dan bukti transfer yang Anda unggah.'],
            ['2. Penggunaan data', 'Data dipakai untuk memproses pesanan, memverifikasi pembayaran, menghubungi Anda terkait pengambilan atau pengantaran, dan menerapkan kupon pada akun Anda.'],
            ['3. Penyimpanan dan keamanan', 'Kata sandi disimpan dalam bentuk terenkripsi. Bukti transfer hanya dapat dilihat oleh Anda dan koordinator produksi. Data tidak dijual atau dibagikan kepada pihak ketiga untuk kepentingan iklan.'],
            ['4. Cookie dan sesi', 'Kami memakai cookie sesi agar Anda tetap masuk dan keranjang tidak hilang. Formulir login dan daftar dilindungi verifikasi bot (Cloudflare Turnstile).'],
            ['5. Hak Anda', 'Anda dapat mengubah data profil kapan saja di halaman Profil saya, dan meminta penghapusan akun melalui WhatsApp toko.'],
            ['6. Kontak', 'Pertanyaan tentang privasi dapat disampaikan melalui WhatsApp atau datang langsung ke dapur kami pada jam layanan.'],
        ],
    ],

    'kebijakan-cookie' => [
        'judul' => 'Kebijakan Cookie',
        'label' => 'Informasi',
        'diperbarui' => '21 Desember 2026',
        'bagian' => [
            ['1. Apa itu cookie', 'Cookie adalah berkas kecil yang disimpan di perangkatmu saat membuka situs Burn & Bliss, supaya situs dapat mengingat sesi dan pilihanmu.'],
            ['2. Cookie yang kami pakai', 'Kami hanya memakai cookie yang diperlukan: sesi masuk, isi keranjang, dan token keamanan form. Verifikasi keamanan Cloudflare Turnstile juga dapat menyimpan cookie sementara.'],
            ['3. Iklan dan pelacakan', 'Saat ini kami tidak memakai cookie iklan atau pelacak pihak ketiga. Datamu tidak dijual atau dibagikan untuk keperluan iklan.'],
            ['4. Lama penyimpanan', 'Cookie sesi dihapus saat kamu menutup browser atau keluar dari akun. Cookie keranjang disimpan paling lama beberapa hari agar pesananmu tidak hilang.'],
            ['5. Mengatur cookie', 'Kamu dapat menghapus atau memblokir cookie lewat pengaturan browser. Beberapa fitur, seperti masuk dan keranjang, mungkin tidak berfungsi tanpa cookie.'],
            ['6. Perubahan kebijakan', 'Kebijakan cookie dapat diperbarui sewaktu-waktu. Tanggal pembaruan terakhir tertera di bagian atas halaman ini.'],
        ],
    ],

];
