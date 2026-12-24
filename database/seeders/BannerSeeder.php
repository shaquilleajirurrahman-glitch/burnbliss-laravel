<?php

namespace Database\Seeders;

use App\Models\Banner;
use Illuminate\Database\Seeder;

class BannerSeeder extends Seeder
{
    /**
     * Banner contoh mengikuti desain Kelola Banner: tiga slide aktif dan satu musiman yang nonaktif.
     * Gambar memakai foto contoh yang sudah disalin ProductSeeder.
     */
    public function run(): void
    {
        $banner = [
            ['judul' => 'Cerita Kami', 'judul_besar' => 'Berawal dari dapur rumahan.', 'deskripsi' => 'Dari adonan yang kami panggang dalam batch kecil, Burn & Bliss tumbuh jadi tempat singgah untuk menikmati pastry hangat dan kopi racikan sendiri.', 'teks_tombol' => 'Kenali Burn & Bliss', 'tautan' => '/tentang-kami', 'urutan' => 1, 'mulai_tayang' => '2026-12-01', 'aktif' => true, 'gambar' => 'products/hero-dapur.jpg'],
            ['judul' => 'Best Seller', 'judul_besar' => 'Favorit yang selalu dicari.', 'deskripsi' => 'Basque burnt cheesecake dan croissant renyah yang paling sering dipesan minggu ini.', 'teks_tombol' => 'Lihat menu', 'tautan' => '/menu', 'urutan' => 2, 'mulai_tayang' => '2026-12-01', 'aktif' => true, 'gambar' => 'products/spread-slice-minuman.jpg'],
            ['judul' => 'Pastry & Sips Pairing', 'judul_besar' => 'Satu pastry, satu minuman.', 'deskripsi' => 'Paket hemat untuk berdua atau sendiri: pilih pastry dan minuman favoritmu.', 'teks_tombol' => 'Lihat promo', 'tautan' => '/promo', 'urutan' => 3, 'mulai_tayang' => '2026-12-01', 'aktif' => true, 'gambar' => 'products/spread-pastry-minuman.jpg'],
            ['judul' => 'Natal Manis', 'judul_besar' => 'Manisnya Natal bersama kami.', 'deskripsi' => 'Paket spesial akhir tahun, tersedia terbatas.', 'teks_tombol' => 'Lihat paket', 'tautan' => '/promo', 'urutan' => 4, 'mulai_tayang' => '2026-12-20', 'aktif' => false, 'gambar' => 'products/spread-milk-tea.jpg'],
        ];

        foreach ($banner as $data) {
            Banner::create($data);
        }
    }
}
