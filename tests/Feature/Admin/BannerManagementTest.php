<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Banner;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BannerManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $koordinator;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->travelTo(CarbonImmutable::parse('2026-12-22 10:00:00'));
        $this->koordinator = User::factory()->role(UserRole::Koordinator)->create();
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function data(array $override = []): array
    {
        return array_merge([
            'judul' => 'Cerita Kami', 'judul_besar' => 'Berawal dari dapur rumahan.', 'deskripsi' => 'Batch kecil setiap pagi.',
            'teks_tombol' => 'Kenali Burn & Bliss', 'tautan' => '/tentang-kami', 'urutan' => 1, 'mulai_tayang' => '2026-12-01', 'aktif' => '1',
            'gambar' => UploadedFile::fake()->image('banner.jpg', 1600, 900)->size(300),
        ], $override);
    }

    private function banner(array $override = []): Banner
    {
        Storage::disk('public')->put('banners/lama.jpg', 'gambar-lama');

        return Banner::create(array_merge([
            'judul' => 'Best Seller', 'teks_tombol' => 'Lihat menu', 'tautan' => '/menu', 'urutan' => 2,
            'mulai_tayang' => '2026-12-01', 'aktif' => true, 'gambar' => 'banners/lama.jpg',
        ], $override));
    }

    public function test_hanya_koordinator_yang_bisa_mengelola_banner(): void
    {
        $banner = $this->banner();
        $this->get('/internal/banner')->assertRedirect('/login');

        foreach ([UserRole::Admin, UserRole::Staf] as $role) {
            $this->actingAs(User::factory()->role($role)->create());
            $this->get('/internal/banner')->assertForbidden();
            $this->get('/internal/banner/create')->assertForbidden();
            $this->post('/internal/banner', $this->data())->assertForbidden();
            $this->put("/internal/banner/{$banner->id}", $this->data())->assertForbidden();
            $this->delete("/internal/banner/{$banner->id}")->assertForbidden();
        }

        $this->assertDatabaseCount('banners', 1);
        $this->actingAs($this->koordinator)->get('/internal/banner')->assertOk();
    }

    public function test_daftar_banner_menampilkan_kolom_dan_status(): void
    {
        $this->banner();
        $this->banner(['judul' => 'Natal Manis', 'teks_tombol' => 'Lihat paket', 'tautan' => '/promo', 'urutan' => 4, 'aktif' => false]);
        $this->banner(['judul' => 'Tahun Baru', 'urutan' => 5, 'mulai_tayang' => '2026-12-30']);

        $this->actingAs($this->koordinator)->get('/internal/banner')->assertOk()
            ->assertSeeInOrder(['Best Seller', 'Lihat menu', '/menu', '2', '1 Des 2026', 'Aktif'])
            ->assertSeeInOrder(['Natal Manis', 'Lihat paket', '/promo', '4', 'Nonaktif'])
            ->assertSeeInOrder(['Tahun Baru', '30 Des 2026', 'Terjadwal']);
    }

    public function test_tambah_banner_menyimpan_data_dan_gambar(): void
    {
        $this->actingAs($this->koordinator)->get('/internal/banner/create')->assertOk()->assertSee('Simpan Banner');

        $this->post('/internal/banner', $this->data())->assertRedirect('/internal/banner');

        $banner = Banner::sole();
        $this->assertSame(['Cerita Kami', '/tentang-kami', 1, true], [$banner->judul, $banner->tautan, $banner->urutan, $banner->aktif]);
        $this->assertSame('2026-12-01', $banner->mulai_tayang->toDateString());
        Storage::disk('public')->assertExists($banner->gambar);
    }

    public function test_kolom_opsional_boleh_kosong(): void
    {
        $this->actingAs($this->koordinator)->post('/internal/banner', $this->data(['judul_besar' => '', 'deskripsi' => '']))->assertRedirect('/internal/banner');

        $banner = Banner::sole();
        $this->assertNull($banner->judul_besar);
        $this->assertNull($banner->deskripsi);
    }

    public function test_validasi_banner(): void
    {
        $this->actingAs($this->koordinator);

        $this->post('/internal/banner', ['judul' => '', 'teks_tombol' => '', 'tautan' => '', 'urutan' => '', 'mulai_tayang' => ''])
            ->assertSessionHasErrors(['judul', 'teks_tombol', 'tautan', 'urutan', 'mulai_tayang', 'gambar']);
        $this->post('/internal/banner', $this->data(['tautan' => 'https://evil.example']))->assertSessionHasErrors('tautan');
        $this->post('/internal/banner', $this->data(['tautan' => '/admin']))->assertSessionHasErrors('tautan');
        $this->post('/internal/banner', $this->data(['urutan' => 0]))->assertSessionHasErrors('urutan');
        $this->post('/internal/banner', $this->data(['mulai_tayang' => '1 Des 2026']))->assertSessionHasErrors('mulai_tayang');
        $this->post('/internal/banner', $this->data(['gambar' => UploadedFile::fake()->create('banner.pdf', 100, 'application/pdf')]))->assertSessionHasErrors('gambar');
        $this->post('/internal/banner', $this->data(['gambar' => UploadedFile::fake()->image('besar.jpg')->size(3000)]))->assertSessionHasErrors('gambar');
        $this->assertDatabaseCount('banners', 0);
    }

    public function test_ubah_banner_tanpa_ganti_gambar_mempertahankan_gambar_lama(): void
    {
        $banner = $this->banner();

        $this->actingAs($this->koordinator)->get("/internal/banner/{$banner->id}/edit")->assertOk()->assertSee('Simpan Perubahan');

        $this->put("/internal/banner/{$banner->id}", $this->data(['judul' => 'Terlaris', 'gambar' => null, 'aktif' => '0']))->assertRedirect('/internal/banner');

        $banner->refresh();
        $this->assertSame(['Terlaris', 'banners/lama.jpg', false], [$banner->judul, $banner->gambar, $banner->aktif]);
        Storage::disk('public')->assertExists('banners/lama.jpg');
    }

    public function test_ganti_gambar_menghapus_file_lama_unggahan_tetapi_tidak_foto_contoh(): void
    {
        $banner = $this->banner();
        Storage::disk('public')->put('products/contoh.jpg', 'foto-contoh');
        $contoh = $this->banner(['judul' => 'Contoh', 'gambar' => 'products/contoh.jpg']);

        $this->actingAs($this->koordinator)->put("/internal/banner/{$banner->id}", $this->data())->assertRedirect();
        $this->put("/internal/banner/{$contoh->id}", $this->data())->assertRedirect();

        Storage::disk('public')->assertMissing('banners/lama.jpg');
        Storage::disk('public')->assertExists('products/contoh.jpg');
    }

    public function test_hapus_banner_menghapus_data_dan_gambar(): void
    {
        $banner = $this->banner();

        $this->actingAs($this->koordinator)->delete("/internal/banner/{$banner->id}")->assertRedirect('/internal/banner');

        $this->assertModelMissing($banner);
        Storage::disk('public')->assertMissing('banners/lama.jpg');
    }

    // ── Beranda ──────────────────────────────────────────────

    public function test_beranda_menampilkan_slide_aktif_berurutan_dan_tab(): void
    {
        $this->banner(['judul' => 'Kedua', 'judul_besar' => 'Slide kedua', 'urutan' => 2]);
        $this->banner(['judul' => 'Pertama', 'judul_besar' => 'Slide pertama', 'deskripsi' => 'Teks pertama.', 'teks_tombol' => 'Ke Promo', 'tautan' => '/promo', 'urutan' => 1]);

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Slide pertama', 'Teks pertama.', 'Ke Promo', 'Slide kedua'])
            ->assertSee('href="'.url('/promo').'"', false)
            ->assertSee('data-go="1"', false);
    }

    public function test_beranda_menyembunyikan_banner_nonaktif_dan_belum_tayang(): void
    {
        $this->banner(['judul' => 'Tampil', 'urutan' => 1]);
        $this->banner(['judul' => 'Nonaktif', 'urutan' => 2, 'aktif' => false]);
        $this->banner(['judul' => 'Besok', 'urutan' => 3, 'mulai_tayang' => '2026-12-23']);

        $this->get('/')->assertOk()->assertSee('Tampil')->assertDontSee('Nonaktif')->assertDontSee('Besok');
    }

    public function test_banner_mulai_tayang_pada_harinya(): void
    {
        $this->banner(['judul' => 'Hari Ini', 'mulai_tayang' => '2026-12-22']);

        $this->get('/')->assertSee('Hari Ini');
    }

    public function test_satu_banner_tanpa_tab_dan_tanpa_label_jika_judul_besar_kosong(): void
    {
        $this->banner(['judul' => 'Satu-satunya']);

        $this->get('/')->assertOk()->assertSee('Satu-satunya')->assertDontSee('role="tablist"', false)->assertDontSee('bb-pill');
    }

    public function test_beranda_tanpa_banner_tetap_tampil(): void
    {
        $this->get('/')->assertOk()->assertDontSee('data-bb-carousel', false)->assertSee('Paling sering dipesan');
    }
}
