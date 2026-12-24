<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Teks yang disamakan dengan desain final (desain adalah acuan untuk copy).
 */
class CopyAlignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_pencarian_menu_kosong_memakai_teks_desain(): void
    {
        $this->get('/menu?q=kopi+hijau')
            ->assertOk()
            ->assertSee('Hasil pencarian')
            ->assertSee('0 hasil')
            ->assertSee('Menu "kopi hijau" tidak ditemukan', false)
            ->assertSee('Coba kata kunci lain, atau kembali ke Semua Menu untuk melihat seluruh pilihan.');
    }

    public function test_promo_memakai_teks_desain(): void
    {
        Package::create(['nama' => 'Pastry & Sips Pairing', 'isi' => '1 Pastry', 'harga' => 49000, 'harga_normal' => 64000, 'aktif' => true]);

        $this->get('/promo')
            ->assertOk()
            ->assertSee('Padukan cheesecake atau pastry hangat')
            ->assertSee('The all-day pairing');
    }

    public function test_form_produk_memakai_label_desain(): void
    {
        $koordinator = User::factory()->role(UserRole::Koordinator)->create();

        $this->actingAs($koordinator)->get('/internal/produk/create')
            ->assertOk()
            ->assertSee('Harga dasar (Rp)')
            ->assertSee('Harga jual = harga dasar + tambahan harga varian.')
            ->assertSee('Tambahan harga (Rp)')
            ->assertSee('Kuota harian varian (pcs)')
            ->assertSee('Foto varian')
            ->assertSee('Varian <span class="js-variant-no">1</span>', false)
            ->assertSee('Mis. Reguler');
    }

    public function test_halaman_kuota_memakai_teks_desain(): void
    {
        $koordinator = User::factory()->role(UserRole::Koordinator)->create();

        $this->actingAs($koordinator)->get('/internal/kuota')
            ->assertOk()
            ->assertSee('Kembali ke daftar produk')
            ->assertSee('Kuota maksimal per varian (pcs)')
            ->assertSee('Belum ada kuota khusus pada filter ini.')
            ->assertSee('Hari Minggu toko tutup, tanggal Minggu tidak bisa diatur.');
    }
}
