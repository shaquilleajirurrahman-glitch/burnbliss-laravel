<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $koordinator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->koordinator = User::factory()->role(UserRole::Koordinator)->create();
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function data(array $override = []): array
    {
        return array_merge(['nama' => 'Musiman', 'slug' => '', 'urutan' => 4, 'tampil_di_menu' => '1', 'aktif' => '1'], $override);
    }

    private function kategori(string $nama = 'Pastry', int $urutan = 2): Category
    {
        return Category::create(['nama' => $nama, 'slug' => str($nama)->slug()->value(), 'urutan' => $urutan]);
    }

    public function test_hanya_koordinator_yang_bisa_mengelola_kategori(): void
    {
        $kategori = $this->kategori();
        $this->get('/internal/kategori')->assertRedirect('/login');

        foreach ([UserRole::Admin, UserRole::Staf] as $role) {
            $this->actingAs(User::factory()->role($role)->create());
            $this->get('/internal/kategori')->assertForbidden();
            $this->get('/internal/kategori/create')->assertForbidden();
            $this->post('/internal/kategori', $this->data())->assertForbidden();
            $this->put("/internal/kategori/{$kategori->id}", $this->data())->assertForbidden();
            $this->delete("/internal/kategori/{$kategori->id}")->assertForbidden();
        }

        $this->assertDatabaseCount('categories', 1);
        $this->actingAs($this->koordinator)->get('/internal/kategori')->assertOk();
    }

    public function test_daftar_menampilkan_jumlah_produk_dan_status(): void
    {
        $pastry = $this->kategori();
        $pastry->products()->create(['nama' => 'Croissant', 'harga' => 26000]);
        $pastry->products()->create(['nama' => 'Egg Tart', 'harga' => 28000]);
        Category::create(['nama' => 'Musiman', 'slug' => 'musiman', 'urutan' => 4, 'tampil_di_menu' => false, 'aktif' => false]);

        $this->actingAs($this->koordinator)->get('/internal/kategori')->assertOk()
            ->assertSeeInOrder(['Pastry', 'pastry', '2 produk', 'Ya', 'Aktif'])
            ->assertSeeInOrder(['Musiman', 'musiman', '0 produk', 'Tidak', 'Nonaktif'])
            ->assertSee('Kategori yang masih punya produk tidak bisa dihapus, hanya dinonaktifkan.');
    }

    public function test_tambah_kategori_membuat_slug_otomatis_dari_nama(): void
    {
        $this->actingAs($this->koordinator)->get('/internal/kategori/create')->assertOk()->assertSee('Simpan Kategori');

        $this->post('/internal/kategori', $this->data(['nama' => 'Kue Kering & Roti']))->assertRedirect('/internal/kategori');

        $kategori = Category::sole();
        $this->assertSame(['Kue Kering & Roti', 'kue-kering-roti', 4, true, true], [$kategori->nama, $kategori->slug, $kategori->urutan, $kategori->tampil_di_menu, $kategori->aktif]);
    }

    public function test_slug_yang_diketik_dirapikan(): void
    {
        $this->actingAs($this->koordinator)->post('/internal/kategori', $this->data(['slug' => ' Menu Baru!! ']));

        $this->assertSame('menu-baru', Category::sole()->slug);
    }

    public function test_validasi_kategori(): void
    {
        $this->kategori('Musiman');
        $this->actingAs($this->koordinator);

        $this->post('/internal/kategori', $this->data(['nama' => '', 'urutan' => '']))->assertSessionHasErrors(['nama', 'slug', 'urutan']);
        $this->post('/internal/kategori', $this->data(['urutan' => 0]))->assertSessionHasErrors('urutan');
        $this->post('/internal/kategori', $this->data())->assertSessionHasErrors(['slug' => 'Slug sudah dipakai kategori lain.']);
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_ubah_kategori_boleh_menyimpan_slug_sendiri_dan_menonaktifkan(): void
    {
        $kategori = $this->kategori();

        $this->actingAs($this->koordinator)->get("/internal/kategori/{$kategori->id}/edit")->assertOk()->assertSee('Simpan Perubahan');

        $this->put("/internal/kategori/{$kategori->id}", $this->data(['nama' => 'Pastry & Roti', 'slug' => 'pastry', 'urutan' => 5, 'tampil_di_menu' => '0', 'aktif' => '0']))
            ->assertRedirect('/internal/kategori');

        $kategori->refresh();
        $this->assertSame(['Pastry & Roti', 'pastry', 5, false, false], [$kategori->nama, $kategori->slug, $kategori->urutan, $kategori->tampil_di_menu, $kategori->aktif]);
    }

    public function test_kategori_tanpa_produk_bisa_dihapus(): void
    {
        $kategori = $this->kategori();

        $this->actingAs($this->koordinator)->delete("/internal/kategori/{$kategori->id}")->assertRedirect('/internal/kategori');

        $this->assertModelMissing($kategori);
    }

    public function test_kategori_yang_masih_punya_produk_tidak_bisa_dihapus(): void
    {
        $kategori = $this->kategori();
        $kategori->products()->create(['nama' => 'Croissant', 'harga' => 26000]);

        $this->actingAs($this->koordinator)->delete("/internal/kategori/{$kategori->id}")
            ->assertSessionHasErrors('hapus');

        $this->assertModelExists($kategori);
    }

    public function test_produk_yang_sudah_dihapus_tetap_menahan_penghapusan_kategori(): void
    {
        $kategori = $this->kategori();
        $kategori->products()->create(['nama' => 'Croissant', 'harga' => 26000])->delete();

        $this->actingAs($this->koordinator)->delete("/internal/kategori/{$kategori->id}")->assertSessionHasErrors('hapus');

        $this->assertModelExists($kategori);
    }

    public function test_kategori_nonaktif_menyembunyikan_produknya_dari_menu_dan_terlaris(): void
    {
        $kategori = $this->kategori('Musiman', 1);
        $produk = Product::create(['category_id' => $kategori->id, 'nama' => 'Kue Natal', 'harga' => 50000]);
        $produk->variants()->create(['nama_varian' => 'Reguler', 'stok' => 5, 'harga_tambahan' => 0]);

        $this->get('/menu')->assertSee('Kue Natal');
        $this->get('/')->assertSee('Kue Natal');

        $kategori->update(['aktif' => false]);

        $this->get('/menu')->assertDontSee('Kue Natal');
        $this->get('/')->assertDontSee('Kue Natal');
    }

    public function test_form_produk_memilih_kategori_dan_menolak_kategori_tak_dikenal(): void
    {
        Storage::fake('public');
        $kategori = $this->kategori('Cheesecake', 1);
        $this->actingAs($this->koordinator)->get('/internal/produk/create')->assertOk()->assertSee('Pilih kategori')->assertSee('Cheesecake');

        $this->post('/internal/produk', ['nama' => 'X', 'harga' => 1000, 'category_id' => 9999, 'variants' => [['nama_varian' => 'A', 'harga_tambahan' => 0, 'stok' => 1]]])
            ->assertSessionHasErrors('category_id');
        $this->post('/internal/produk', ['nama' => 'X', 'harga' => 1000, 'variants' => [['nama_varian' => 'A', 'harga_tambahan' => 0, 'stok' => 1]]])
            ->assertSessionHasErrors(['category_id' => 'Pilih kategori produk.']);

        $this->post('/internal/produk', [
            'nama' => 'Croissant', 'category_id' => $kategori->id, 'harga' => 26000,
            'gambar' => UploadedFile::fake()->image('p.jpg', 600, 600)->size(200),
            'variants' => [['nama_varian' => 'Reguler', 'harga_tambahan' => 0, 'stok' => 10, 'kuota_harian' => 30]],
        ])->assertRedirect('/internal/produk');

        $this->assertSame($kategori->id, Product::sole()->category_id);
        $this->get('/internal/produk')->assertSee('Cheesecake');
    }
}
