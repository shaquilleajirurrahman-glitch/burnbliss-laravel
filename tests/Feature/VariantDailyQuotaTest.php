<?php

namespace Tests\Feature;

use App\Models\DailyQuota;
use App\Models\Package;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\PackageAvailability;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * "Kuota harian varian": batas bawaan per varian (product_variants.kuota_harian) yang berlaku pada
 * tanggal yang belum punya baris di daily_quotas. Baris daily_quotas tetap menimpanya.
 */
class VariantDailyQuotaTest extends TestCase
{
    use RefreshDatabase;

    private ProductVariant $slice;

    private ProductVariant $whole;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo(CarbonImmutable::parse('2026-10-20 10:00:00'));

        $product = Product::create(['nama' => 'Basque Burnt', 'harga' => 20000]);
        $this->slice = $product->variants()->create(['nama_varian' => 'Slice', 'stok' => 100, 'kuota_harian' => 30, 'harga_tambahan' => 0]);
        $this->whole = $product->variants()->create(['nama_varian' => 'Whole', 'stok' => 100, 'kuota_harian' => 3, 'harga_tambahan' => 100000]);
    }

    public function test_varian_baru_otomatis_mendapat_kuota_harian_standar(): void
    {
        $baru = Product::create(['nama' => 'Egg Tart', 'harga' => 28000])
            ->variants()->create(['nama_varian' => 'Reguler', 'stok' => 5, 'harga_tambahan' => 0]);

        $this->assertSame(30, $baru->fresh()->kuota_harian);
    }

    public function test_sisa_katalog_memakai_kuota_harian_tiap_varian(): void
    {
        $this->getJson('/menu/kuota?tanggal=2026-10-22')
            ->assertOk()
            ->assertJsonPath("sisa.{$this->slice->id}", 30)
            ->assertJsonPath("sisa.{$this->whole->id}", 3);

        // Baris daily_quotas menimpa kuota bawaan pada tanggal itu saja.
        DailyQuota::create(['tanggal' => '2026-10-23', 'product_variant_id' => $this->whole->id, 'kuota_maksimal' => 8, 'kuota_terpakai' => 2]);

        $this->getJson('/menu/kuota?tanggal=2026-10-23')->assertJsonPath("sisa.{$this->whole->id}", 6);
        $this->getJson('/menu/kuota?tanggal=2026-10-22')->assertJsonPath("sisa.{$this->whole->id}", 3);
    }

    public function test_checkout_mencatat_dan_menegakkan_kuota_harian_varian(): void
    {
        $data = [
            'nama_pelanggan' => 'Sinta Wijaya', 'nomor_hp' => '0812-3456-7890',
            'metode_pengiriman' => 'ambil_sendiri', 'metode_pembayaran' => 'cash', 'tanggal_ambil' => '2026-10-22',
        ];

        // 4 pcs Whole melebihi kuota harian 3 pcs -> ditolak, tidak ada pesanan.
        $this->postJson('/cart/add', ['variant_id' => $this->whole->id, 'jumlah' => 4])->assertOk();
        $this->from('/checkout')->post('/checkout', $data)->assertSessionHasErrors('tanggal_ambil');
        $this->assertDatabaseCount('orders', 0);

        // 3 pcs pas dengan kuota: baris daily_quotas dibuat dengan kuota maksimal = kuota harian varian itu.
        $this->postJson('/cart/update', ['variant_id' => $this->whole->id, 'jumlah' => 3])->assertOk();
        $this->post('/checkout', $data)->assertSessionHasNoErrors();

        $kuota = DailyQuota::where('tanggal', '2026-10-22')->where('product_variant_id', $this->whole->id)->sole();
        $this->assertSame([3, 3], [$kuota->kuota_maksimal, $kuota->kuota_terpakai]);
    }

    public function test_paket_habis_mengikuti_kuota_harian_varian_penentu(): void
    {
        $paket = Package::create(['nama' => 'Paket Whole', 'isi' => '1 Whole', 'harga' => 100000, 'harga_normal' => 120000, 'aktif' => true]);
        $paket->variants()->sync([$this->whole->id]);
        $ketersediaan = app(PackageAvailability::class);

        $this->assertFalse($ketersediaan->habis($paket, '2026-10-22'));

        DailyQuota::create(['tanggal' => '2026-10-23', 'product_variant_id' => $this->whole->id, 'kuota_maksimal' => 3, 'kuota_terpakai' => 3]);

        $this->assertTrue($ketersediaan->habis($paket, '2026-10-23'));
        $this->assertFalse($ketersediaan->habis($paket, '2026-10-22'));
    }
}
