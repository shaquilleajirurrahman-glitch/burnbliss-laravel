<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class ProductSeeder extends Seeder
{
    /**
     * Menu mengikuti desain final: 3 kategori, 12 produk. Cheesecake punya varian Slice
     * (Basque Original juga Whole 16 cm); pastry dan minuman punya varian Reguler.
     */
    public function run(): void
    {
        $this->salinFotoProduk();

        $kategori = collect([
            'Cheesecake' => 1,
            'Pastry' => 2,
            'Minuman' => 3,
            'Musiman' => 4, // contoh kategori nonaktif (tanpa produk), seperti di desain Kelola Kategori
        ])->map(fn (int $urutan, string $nama) => Category::create([
            'nama' => $nama,
            'slug' => str($nama)->slug()->value(),
            'urutan' => $urutan,
            'tampil_di_menu' => $nama !== 'Musiman',
            'aktif' => $nama !== 'Musiman',
        ]));

        // [kategori, nama, deskripsi, tagline, badge, harga dasar, foto, [[varian, tambahan harga, stok], ...]]
        $menu = [
            ['Cheesecake', 'Basque Burnt Original', 'Cheesecake klasik dengan permukaan karamel eksotis dan bagian tengah yang lumer lembut.', '100% Elle & Vire', 'Best Seller', 45000, 'basque-original', [['Slice', 0, 26], ['Whole 16 cm', 195000, 6]]],
            ['Cheesecake', 'Matcha Cheesecake', 'Perpaduan gurihnya cream cheese dengan aroma earthy matcha autentik yang tidak pahit.', 'Uji Matcha', 'Favorit', 50000, 'matcha-cheesecake', [['Slice', 0, 29]]],
            ['Cheesecake', 'Oreo Cheesecake', 'Lembutnya burnt cheesecake bertabur remahan biskuit Oreo renyah di setiap gigitan.', 'Crunchy & Creamy', null, 48000, 'oreo-cheesecake', [['Slice', 0, 30]]],
            ['Cheesecake', 'Brownies Cheesecake', 'Lapisan fudgy brownies cokelat Belgia Callebaut berpadu dengan creamy cheesecake di atasnya.', 'Callebaut Chocolate', null, 52000, 'brownies-cheesecake', [['Slice', 0, 31]]],
            ['Pastry', 'Classic Pain au Chocolat', 'Pastry berlapis yang renyah dan buttery dengan dua batang cokelat Belgia pekat di dalamnya.', 'Belgian Chocolate', 'New', 32000, 'pain-au-chocolat', [['Reguler', 0, 22]]],
            ['Pastry', 'Egg Tart', 'Kulit pastry berlapis yang renyah dengan custard telur lembut, creamy, dan terkaramelisasi.', 'Silky Egg Custard', 'New', 28000, 'egg-tart', [['Reguler', 0, 26]]],
            ['Pastry', 'Butter Croissant', 'Croissant klasik berlapis dengan aroma butter yang kaya, bagian luar renyah dan dalamnya airy.', 'French Butter', null, 26000, 'butter-croissant', [['Reguler', 0, 11]]],
            ['Pastry', 'Almond Croissant', 'Croissant buttery berisi krim almond, bertabur irisan almond panggang dan gula halus.', 'Roasted Almond', 'Favorit', 34000, 'almond-croissant', [['Reguler', 0, 27]]],
            ['Minuman', 'Kopi Susu B&B', 'Espresso racikan khas dengan susu segar dan gula aren organik, pas menemani manisnya cheesecake.', 'House Blend & Aren', null, 25000, 'kopi-susu', [['Reguler', 0, 34]]],
            ['Minuman', 'Signature Milk Tea', 'Seduhan teh hitam aromatik dengan susu creamy yang ringan dan menyegarkan.', 'Brewed Black Tea', null, 24000, 'signature-milk-tea', [['Reguler', 0, 35]]],
            ['Minuman', 'Iced Matcha Latte', 'Ceremonial matcha autentik dengan susu segar creamy, earthy, dan seimbang tanpa rasa pahit.', 'Pure Matcha', 'New', 30000, 'iced-matcha-latte', [['Reguler', 0, 28]]],
            ['Minuman', 'Iced Americano', 'Double shot espresso house blend dengan air dan es, clean, bold, dan menyegarkan.', 'Double Espresso', null, 22000, 'iced-americano', [['Reguler', 0, 33]]],
        ];

        foreach ($menu as [$kat, $nama, $deskripsi, $tagline, $badge, $harga, $foto, $varian]) {
            $product = Product::create([
                'category_id' => $kategori[$kat]->id,
                'nama' => $nama,
                'deskripsi' => $deskripsi,
                'tagline' => $tagline,
                'badge' => $badge,
                'harga' => $harga,
                'gambar' => "products/{$foto}.jpg",
            ]);

            foreach ($varian as [$namaVarian, $tambahan, $stok]) {
                $product->variants()->create([
                    'nama_varian' => $namaVarian,
                    'stok' => $stok,
                    // Kuota harian bawaan: Whole dibuat terbatas, lainnya memakai angka standar.
                    'kuota_harian' => str_starts_with($namaVarian, 'Whole') ? 10 : config('burnbliss.kuota_default'),
                    'harga_tambahan' => $tambahan,
                ]);
            }
        }
    }

    /**
     * Foto contoh disimpan di database/seeders/images (ikut Git) lalu disalin ke disk "public",
     * karena storage/app/public tidak di-commit. Butuh `sail artisan storage:link` sekali.
     */
    private function salinFotoProduk(): void
    {
        foreach (File::files(database_path('seeders/images')) as $file) {
            Storage::disk('public')->putFileAs('products', $file->getPathname(), $file->getFilename());
        }
    }
}
