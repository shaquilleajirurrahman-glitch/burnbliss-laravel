<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    /**
     * Paket bundling contoh mengikuti desain final. Foto memakai gambar yang disalin ProductSeeder
     * (jalankan ProductSeeder dulu). "Paket Natal" sengaja nonaktif seperti di desain Kelola Paket.
     * Varian penentu ketersediaan: paket "Pairing" dibiarkan kosong (isinya bebas pilih, selalu tersedia),
     * paket lain mengikuti varian utamanya (Slice / Whole 16 cm Basque Original).
     */
    public function run(): void
    {
        $paket = [
            [
                'nama' => 'Pastry & Sips Pairing',
                'deskripsi' => 'Pilih 1 pastry favorit—Butter Croissant, Pain au Chocolat, Almond Croissant, atau Egg Tart—dengan 1 gelas Iced Matcha atau Americano.',
                'isi' => "1 Pastry (Croissant / Pain au Chocolat / Egg Tart)\n1 Iced Matcha / Americano / Kopi Susu",
                'harga' => 49000, 'harga_normal' => 64000, 'badge' => 'Paling laris',
                'gambar' => 'products/spread-pastry-minuman.jpg', 'aktif' => true,
            ],
            [
                'nama' => 'Paket Berdua Manis',
                'deskripsi' => 'Paket hemat: 2 pastry atau slice cheesecake dan 2 minuman pilihan. Harga paket berlaku untuk semua pembeli, tanpa perlu masuk.',
                'isi' => "2 Pastry atau Slice Cheesecake Bebas Pilih\n2 Minuman Pilihan termasuk Matcha & Americano",
                'harga' => 99000, 'harga_normal' => 128000, 'badge' => null,
                'gambar' => 'products/spread-slice-minuman.jpg', 'aktif' => true,
            ],
            [
                'nama' => 'Paket Rame-Rame Whole',
                'deskripsi' => '1 whole Basque Burnt Cheesecake (16 cm) lengkap dengan 4 pastry dan 4 minuman pilihan, pas untuk acara kumpul.',
                'isi' => "1 Whole Basque Burnt Cheesecake (Diameter 16cm)\n4 Pastry Pilihan + 4 Minuman Pilihan",
                'harga' => 295000, 'harga_normal' => 375000, 'badge' => 'Cocok buat acara',
                'gambar' => 'products/spread-milk-tea.jpg', 'aktif' => true,
            ],
            [
                'nama' => 'Paket Natal',
                'deskripsi' => 'Paket spesial Natal: 1 whole cheesecake dan 4 pastry.',
                'isi' => "1 Whole Basque Burnt Cheesecake\n4 Pastry Pilihan",
                'harga' => 350000, 'harga_normal' => 380000, 'badge' => null,
                'gambar' => 'products/hero-dapur.jpg', 'aktif' => false,
            ],
        ];

        $penentu = [
            'Paket Berdua Manis' => ['Basque Burnt Original' => 'Slice'],
            'Paket Rame-Rame Whole' => ['Basque Burnt Original' => 'Whole 16 cm'],
            'Paket Natal' => ['Basque Burnt Original' => 'Whole 16 cm'],
        ];

        foreach ($paket as $data) {
            $package = Package::create($data);

            foreach ($penentu[$package->nama] ?? [] as $produk => $varian) {
                $id = ProductVariant::where('nama_varian', $varian)
                    ->whereHas('product', fn ($q) => $q->where('nama', $produk))
                    ->value('id');

                if ($id) {
                    $package->variants()->attach($id);
                }
            }
        }
    }
}
