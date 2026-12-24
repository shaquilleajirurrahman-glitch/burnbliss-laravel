<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Package;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PackageManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $koordinator;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->koordinator = User::factory()->role(UserRole::Koordinator)->create();
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function data(array $override = []): array
    {
        return array_merge([
            'nama' => 'Paket Berdua Manis',
            'deskripsi' => 'Dua pastry dan dua minuman.',
            'isi' => "2 Pastry\n2 Minuman",
            'harga' => 99000,
            'harga_normal' => 128000,
            'badge' => '',
            'aktif' => '1',
            'gambar' => UploadedFile::fake()->image('paket.jpg', 800, 600)->size(300),
        ], $override);
    }

    private function paketAwal(): Package
    {
        Storage::disk('public')->put('packages/lama.jpg', 'foto-lama');

        return Package::create([
            'nama' => 'Pastry & Sips Pairing', 'isi' => "1 Pastry\n1 Minuman", 'harga' => 49000,
            'harga_normal' => 64000, 'gambar' => 'packages/lama.jpg', 'aktif' => true,
        ]);
    }

    public function test_hanya_koordinator_yang_bisa_mengelola_paket(): void
    {
        $paket = $this->paketAwal();
        $this->get('/internal/paket')->assertRedirect('/login');

        foreach ([UserRole::Admin, UserRole::Staf] as $role) {
            $user = User::factory()->role($role)->create();
            $this->actingAs($user)->get('/internal/paket')->assertForbidden();
            $this->actingAs($user)->get('/internal/paket/create')->assertForbidden();
            $this->actingAs($user)->post('/internal/paket', $this->data())->assertForbidden();
            $this->actingAs($user)->put("/internal/paket/{$paket->id}", $this->data())->assertForbidden();
            $this->actingAs($user)->delete("/internal/paket/{$paket->id}")->assertForbidden();
        }

        $this->assertDatabaseCount('packages', 1);
    }

    public function test_daftar_paket_menampilkan_isi_hemat_dan_status(): void
    {
        $this->paketAwal();
        Package::create(['nama' => 'Paket Natal', 'isi' => "1 Whole\n4 Pastry", 'harga' => 350000, 'harga_normal' => 380000, 'aktif' => false]);

        $this->actingAs($this->koordinator)->get('/internal/paket')->assertOk()
            ->assertSee('1 Pastry + 1 Minuman')
            ->assertSee('Rp 15.000')
            ->assertSee('Nonaktif')
            ->assertSee('Kupon tidak berlaku untuk paket bundling');
    }

    public function test_koordinator_menambah_paket_dengan_foto(): void
    {
        $this->actingAs($this->koordinator)->post('/internal/paket', $this->data())->assertRedirect('/internal/paket');

        $paket = Package::sole();
        $this->assertSame('Paket Berdua Manis', $paket->nama);
        $this->assertTrue($paket->aktif);
        $this->assertNull($paket->badge);
        Storage::disk('public')->assertExists($paket->gambar);
        $this->assertStringStartsWith('packages/', $paket->gambar);
    }

    public function test_koordinator_memilih_varian_penentu_dan_bisa_mengubahnya(): void
    {
        $produk = Product::create(['nama' => 'Basque', 'harga' => 20000]);
        $slice = $produk->variants()->create(['nama_varian' => 'Slice', 'stok' => 5, 'harga_tambahan' => 0]);
        $whole = $produk->variants()->create(['nama_varian' => 'Whole', 'stok' => 5, 'harga_tambahan' => 100000]);

        $this->actingAs($this->koordinator)->get('/internal/paket/create')->assertOk()
            ->assertSee('Varian penentu ketersediaan')->assertSee('Slice')->assertSee('Whole');

        $this->actingAs($this->koordinator)->post('/internal/paket', $this->data(['variant_ids' => [$slice->id, $whole->id]]))
            ->assertRedirect('/internal/paket');
        $paket = Package::sole();
        $this->assertEqualsCanonicalizing([$slice->id, $whole->id], $paket->variants->modelKeys());

        $this->actingAs($this->koordinator)->get('/internal/paket')->assertSee('Penentu ketersediaan: Basque Slice, Basque Whole');

        // Ubah: hanya Whole yang dicentang; tanpa centang sama sekali = paket selalu tersedia.
        $this->actingAs($this->koordinator)->put("/internal/paket/{$paket->id}", $this->data(['variant_ids' => [$whole->id], 'gambar' => null]))
            ->assertRedirect('/internal/paket');
        $this->assertSame([$whole->id], $paket->fresh()->variants->modelKeys());

        $this->actingAs($this->koordinator)->put("/internal/paket/{$paket->id}", $this->data(['gambar' => null]))->assertRedirect('/internal/paket');
        $this->assertCount(0, $paket->fresh()->variants);
    }

    public function test_varian_penentu_harus_varian_yang_ada_dan_belum_dihapus(): void
    {
        $produk = Product::create(['nama' => 'Basque', 'harga' => 20000]);
        $hapus = $produk->variants()->create(['nama_varian' => 'Lama', 'stok' => 5, 'harga_tambahan' => 0]);
        $hapus->delete();

        $this->actingAs($this->koordinator)->post('/internal/paket', $this->data(['variant_ids' => [$hapus->id]]))
            ->assertSessionHasErrors('variant_ids.0');
        $this->actingAs($this->koordinator)->post('/internal/paket', $this->data(['variant_ids' => [999999]]))
            ->assertSessionHasErrors('variant_ids.0');
        $this->assertDatabaseCount('packages', 0);
    }

    public function test_validasi_paket(): void
    {
        $this->actingAs($this->koordinator)->post('/internal/paket', $this->data([
            'nama' => '', 'isi' => '', 'harga' => 0, 'harga_normal' => 0, 'gambar' => null,
        ]))->assertSessionHasErrors(['nama', 'isi', 'harga', 'harga_normal', 'gambar']);

        // Harga normal tidak boleh lebih kecil dari harga paket.
        $this->actingAs($this->koordinator)->post('/internal/paket', $this->data(['harga' => 100000, 'harga_normal' => 90000]))
            ->assertSessionHasErrors('harga_normal');

        $this->actingAs($this->koordinator)->post('/internal/paket', $this->data(['gambar' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors('gambar');

        $this->assertDatabaseCount('packages', 0);
    }

    public function test_ubah_paket_tanpa_foto_baru_mempertahankan_foto_lama(): void
    {
        $paket = $this->paketAwal();

        $this->actingAs($this->koordinator)
            ->put("/internal/paket/{$paket->id}", $this->data(['nama' => 'Pairing Baru', 'harga' => 52000, 'aktif' => '0', 'gambar' => null]))
            ->assertRedirect('/internal/paket');

        $paket->refresh();
        $this->assertSame(['Pairing Baru', 52000, false, 'packages/lama.jpg'], [$paket->nama, $paket->harga, $paket->aktif, $paket->gambar]);
        Storage::disk('public')->assertExists('packages/lama.jpg');
    }

    public function test_ganti_foto_menghapus_foto_lama_di_folder_paket(): void
    {
        $paket = $this->paketAwal();

        $this->actingAs($this->koordinator)->put("/internal/paket/{$paket->id}", $this->data())->assertRedirect('/internal/paket');

        Storage::disk('public')->assertMissing('packages/lama.jpg');
        Storage::disk('public')->assertExists($paket->fresh()->gambar);
    }

    public function test_hapus_paket_soft_delete_dan_hilang_dari_promo(): void
    {
        $paket = $this->paketAwal();

        $this->actingAs($this->koordinator)->delete("/internal/paket/{$paket->id}")->assertRedirect('/internal/paket');

        $this->assertSoftDeleted($paket);
        $this->get('/promo')->assertSee('Belum ada paket promo');
    }

    public function test_menu_kelola_menampilkan_paket_bundling_hanya_untuk_koordinator(): void
    {
        $this->actingAs($this->koordinator)->get('/internal/dashboard')->assertSee('Paket Bundling');

        $this->actingAs(User::factory()->role(UserRole::Admin)->create())->get('/internal/pesanan')->assertDontSee('Paket Bundling');
    }
}
