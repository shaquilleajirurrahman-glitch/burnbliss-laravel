<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\DailyQuota;
use App\Models\Order;
use App\Models\Package;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Services\OrderTimeline;
use App\Services\SalesReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Paket bundling: promo, keranjang, checkout (tanpa stok/kuota), tampilan pesanan, dan laporan.
 */
class PackageOrderTest extends TestCase
{
    use RefreshDatabase;

    private Package $paket;

    private ProductVariant $varian;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->travelTo(CarbonImmutable::parse('2026-10-20 10:00:00'));

        $this->paket = Package::create([
            'nama' => 'Pastry & Sips Pairing', 'deskripsi' => 'Satu pastry dan satu minuman.',
            'isi' => "1 Pastry\n1 Minuman", 'harga' => 49000, 'harga_normal' => 64000, 'aktif' => true,
        ]);
        $this->varian = Product::create(['nama' => 'Basque', 'harga' => 20000])
            ->variants()->create(['nama_varian' => 'Original', 'stok' => 10, 'harga_tambahan' => 0]);
    }

    private function tambahPaket(int $jumlah = 1, ?Package $paket = null): void
    {
        $this->postJson('/cart/paket/add', ['paket_id' => ($paket ?? $this->paket)->id, 'jumlah' => $jumlah])->assertOk();
    }

    /**
     * @return array<string, string>
     */
    private function dataCheckout(array $override = []): array
    {
        return array_merge([
            'nama_pelanggan' => 'Sinta Wijaya', 'nomor_hp' => '0812-3456-7890',
            'metode_pengiriman' => 'ambil_sendiri', 'metode_pembayaran' => 'transfer', 'tanggal_ambil' => '2026-10-22',
        ], $override);
    }

    // ── Promo ────────────────────────────────────────────────

    public function test_halaman_promo_hanya_menampilkan_paket_aktif(): void
    {
        Package::create(['nama' => 'Paket Natal', 'isi' => '1 Whole', 'harga' => 350000, 'harga_normal' => 380000, 'aktif' => false]);

        $this->get('/promo')->assertOk()
            ->assertSee('Pastry &amp; Sips Pairing', false)
            ->assertSee('Rp 49.000')
            ->assertSee('Hemat Rp 15rb')
            ->assertDontSee('Paket Natal');
    }

    public function test_promo_tanpa_paket_menampilkan_keadaan_kosong(): void
    {
        Package::query()->delete();

        $this->get('/promo')->assertOk()->assertSee('Belum ada paket promo');
    }

    public function test_beranda_menampilkan_paket_pertama_di_pita_promo(): void
    {
        $this->get('/')->assertOk()->assertSee('Pastry &amp; Sips Pairing', false)->assertSee('Rp 49.000');

        Package::query()->delete();
        $this->get('/')->assertOk()->assertDontSee('Promo bundling');
    }

    // ── Keranjang ────────────────────────────────────────────

    public function test_paket_masuk_keranjang_dan_dihitung_dalam_total_serta_jumlah_item(): void
    {
        $this->tambahPaket(2);
        $this->postJson('/cart/add', ['variant_id' => $this->varian->id, 'jumlah' => 1])->assertOk();

        $this->get('/cart')->assertOk()->assertSee('Pastry &amp; Sips Pairing', false)->assertSee('Rp 118.000');

        $res = $this->postJson('/cart/paket/update', ['paket_id' => $this->paket->id, 'jumlah' => 3])->assertOk();
        $res->assertJsonPath('cart_count', 4)
            ->assertJsonPath('item.subtotal', 147000)
            ->assertJsonPath('total', 167000);
    }

    public function test_paket_nonaktif_atau_tidak_ada_ditolak(): void
    {
        $nonaktif = Package::create(['nama' => 'Paket Natal', 'isi' => '1 Whole', 'harga' => 350000, 'harga_normal' => 380000, 'aktif' => false]);

        $this->postJson('/cart/paket/add', ['paket_id' => $nonaktif->id])->assertStatus(422)->assertJsonValidationErrors('paket_id');
        $this->postJson('/cart/paket/add', ['paket_id' => 9999])->assertStatus(422)->assertJsonValidationErrors('paket_id');
    }

    public function test_paket_dihapus_dari_keranjang(): void
    {
        $this->tambahPaket();

        $this->postJson('/cart/paket/remove', ['paket_id' => $this->paket->id])->assertOk()->assertJsonPath('cart_count', 0);
    }

    public function test_paket_yang_dinonaktifkan_hilang_dari_keranjang(): void
    {
        $this->tambahPaket();
        $this->paket->update(['aktif' => false]);

        $this->get('/cart')->assertOk()->assertDontSee('Pastry &amp; Sips Pairing', false);
    }

    public function test_tanggal_hari_minggu_ditolak_saat_menambah_paket(): void
    {
        $this->postJson('/cart/paket/add', ['paket_id' => $this->paket->id, 'tanggal_ambil' => '2026-10-25'])
            ->assertStatus(422)->assertJsonValidationErrors('tanggal_ambil');
    }

    // ── Checkout ─────────────────────────────────────────────

    public function test_checkout_hanya_berisi_paket_membuat_pesanan_tanpa_stok_dan_kuota(): void
    {
        $this->tambahPaket(2);

        $this->get('/checkout')->assertOk()->assertSee('Paket bundling');
        $this->post('/checkout', $this->dataCheckout())->assertRedirect();

        $order = Order::with('items')->firstOrFail();
        $this->assertSame(98000, $order->total_harga);
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->status);
        $item = $order->items->sole();
        $this->assertSame($this->paket->id, $item->package_id);
        $this->assertNull($item->product_variant_id);
        $this->assertSame([2, 49000, 98000], [$item->jumlah, $item->harga_satuan, $item->subtotal]);
        $this->assertSame(10, $this->varian->fresh()->stok);
        $this->assertDatabaseCount('daily_quotas', 0);
        $this->assertSame(0, app(CartService::class)->count());
    }

    public function test_checkout_campuran_paket_dan_produk(): void
    {
        $this->tambahPaket();
        $this->postJson('/cart/add', ['variant_id' => $this->varian->id, 'jumlah' => 2])->assertOk();

        $this->post('/checkout', $this->dataCheckout())->assertRedirect();

        $order = Order::with('items')->firstOrFail();
        $this->assertSame(49000 + 40000, $order->total_harga);
        $this->assertCount(2, $order->items);
        $this->assertSame(8, $this->varian->fresh()->stok);
    }

    public function test_harga_paket_di_pesanan_tidak_berubah_saat_harga_paket_diubah(): void
    {
        $this->tambahPaket();
        $this->post('/checkout', $this->dataCheckout())->assertRedirect();

        $this->paket->update(['harga' => 59000]);

        $this->assertSame(49000, Order::firstOrFail()->items()->sole()->harga_satuan);
    }

    public function test_checkout_menolak_paket_yang_dinonaktifkan_sebelum_pesan(): void
    {
        $this->tambahPaket();
        // Keranjang masih menyimpan id; paket dinonaktifkan sebelum tombol Buat Pesanan.
        $this->paket->update(['aktif' => false]);

        $this->post('/checkout', $this->dataCheckout())->assertSessionHasErrors('keranjang');
        $this->assertDatabaseCount('orders', 0);
    }

    // ── Tampilan pesanan & laporan ───────────────────────────

    private function pesananLunas(): Order
    {
        $this->tambahPaket(2);
        $this->post('/checkout', $this->dataCheckout())->assertRedirect();
        $order = Order::firstOrFail();
        $order->payments()->create(['metode' => $order->metode_pembayaran, 'jumlah' => $order->total_harga, 'status' => PaymentStatus::Diterima]);

        return $order;
    }

    // ── Varian penentu ketersediaan ──────────────────────────

    public function test_paket_tanpa_varian_penentu_selalu_tersedia_walau_semua_stok_habis(): void
    {
        $this->varian->update(['stok' => 0]);

        $this->get('/promo?tanggal=2026-10-22')->assertOk()->assertDontSee('Habis hari ini');
        $this->tambahPaket();
    }

    public function test_paket_habis_bila_stok_varian_penentu_habis(): void
    {
        $this->paket->variants()->attach($this->varian);
        $this->varian->update(['stok' => 0]);

        $this->get('/promo')->assertOk()->assertSee('Habis hari ini');

        $this->postJson('/cart/paket/add', ['paket_id' => $this->paket->id, 'jumlah' => 1, 'tanggal_ambil' => '2026-10-22'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tanggal_ambil')
            ->assertJsonFragment(['tanggal_ambil' => ['Paket Pastry & Sips Pairing habis pada '.\App\Support\PreOrder::format('2026-10-22').' (Basque Original sudah habis). Pilih tanggal lain.']]);
    }

    public function test_paket_habis_hanya_pada_tanggal_kuota_varian_penentu_penuh(): void
    {
        $this->paket->variants()->attach($this->varian);
        DailyQuota::create(['tanggal' => '2026-10-22', 'product_variant_id' => $this->varian->id, 'kuota_maksimal' => 5, 'kuota_terpakai' => 5]);

        $this->postJson('/cart/paket/add', ['paket_id' => $this->paket->id, 'tanggal_ambil' => '2026-10-22'])->assertStatus(422);
        $this->postJson('/cart/paket/add', ['paket_id' => $this->paket->id, 'tanggal_ambil' => '2026-10-23'])->assertOk();
    }

    public function test_checkout_menolak_paket_bila_varian_penentu_habis_pada_tanggal_ambil(): void
    {
        $this->paket->variants()->attach($this->varian);
        $this->tambahPaket();
        DailyQuota::create(['tanggal' => '2026-10-22', 'product_variant_id' => $this->varian->id, 'kuota_maksimal' => 5, 'kuota_terpakai' => 5]);

        $this->post('/checkout', $this->dataCheckout())->assertSessionHasErrors('tanggal_ambil');
        $this->assertDatabaseCount('orders', 0);

        // Tanggal lain masih tersedia.
        $this->post('/checkout', $this->dataCheckout(['tanggal_ambil' => '2026-10-23']))->assertRedirect();
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_checkout_menghitung_pcs_varian_penentu_yang_sama_di_keranjang(): void
    {
        // Sisa kuota 1 pcs: satu varian itu diambil oleh produk di keranjang, jadi paket yang bergantung padanya habis.
        $this->paket->variants()->attach($this->varian);
        DailyQuota::create(['tanggal' => '2026-10-22', 'product_variant_id' => $this->varian->id, 'kuota_maksimal' => 5, 'kuota_terpakai' => 4]);
        $this->tambahPaket();
        $this->postJson('/cart/add', ['variant_id' => $this->varian->id, 'jumlah' => 1])->assertOk();

        $this->post('/checkout', $this->dataCheckout())->assertSessionHasErrors('tanggal_ambil');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_timeline_pelanggan_memuat_nama_paket(): void
    {
        $order = $this->pesananLunas();

        $item = app(OrderTimeline::class)->toArray($order->fresh())['order']['items'][0];

        $this->assertSame('Pastry & Sips Pairing', $item['produk']);
        $this->assertSame('Paket bundling', $item['nama']);
    }

    public function test_laporan_penjualan_memuat_baris_paket(): void
    {
        $this->pesananLunas();
        $dari = CarbonImmutable::parse('2026-10-01');
        $sampai = CarbonImmutable::parse('2026-10-31');
        $laporan = app(SalesReport::class);

        $this->assertSame(98000, $laporan->summary($laporan->rows($dari, $sampai))['total_pendapatan']);
        $baris = $laporan->penjualanPerVarian($dari, $sampai)->firstWhere('nama', 'Paket: Pastry & Sips Pairing');
        $this->assertSame([98000, 2], [$baris['omzet'], $baris['pcs']]);
    }
}
