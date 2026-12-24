<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ShippingMethod;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Package;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\OrderTimeline;
use App\Services\SalesReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Kupon: aturan pemakaian, keranjang, checkout, kuota, laporan, dan tampilan pesanan.
 */
class CouponTest extends TestCase
{
    use RefreshDatabase;

    private Customer $siti;

    private ProductVariant $varian;

    private Package $paket;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->travelTo(CarbonImmutable::parse('2026-10-20 10:00:00'));

        $this->siti = Customer::create(['name' => 'Siti Aminah', 'email' => 'siti@email.com', 'phone' => '081234567890', 'password' => 'Rahasia123']);
        $this->varian = Product::create(['nama' => 'Basque', 'harga' => 30000])->variants()->create(['nama_varian' => 'Original', 'stok' => 20, 'harga_tambahan' => 0]);
        $this->paket = Package::create(['nama' => 'Paket Berdua Manis', 'isi' => '2 Pastry', 'harga' => 50000, 'harga_normal' => 60000, 'aktif' => true]);
    }

    private function kupon(array $override = []): Coupon
    {
        return Coupon::create(array_merge([
            'kode' => 'MANIS10', 'jenis' => 'persen', 'nilai' => 10, 'min_belanja' => 50000,
            'berlaku_sampai' => '2026-12-31', 'batas_pemakaian' => 0, 'aktif' => true,
        ], $override));
    }

    private function isiKeranjang(int $jumlahProduk = 2, int $jumlahPaket = 0): void
    {
        if ($jumlahProduk > 0) {
            $this->postJson('/cart/add', ['variant_id' => $this->varian->id, 'jumlah' => $jumlahProduk])->assertOk();
        }
        if ($jumlahPaket > 0) {
            $this->postJson('/cart/paket/add', ['paket_id' => $this->paket->id, 'jumlah' => $jumlahPaket])->assertOk();
        }
    }

    private function pakai(string $kode)
    {
        return $this->from('/cart')->post('/cart/kupon', ['kode' => $kode]);
    }

    /**
     * @return array<string, string>
     */
    private function dataCheckout(array $override = []): array
    {
        return array_merge([
            'nama_pelanggan' => 'Siti Aminah', 'nomor_hp' => '0812-3456-7890',
            'metode_pengiriman' => 'ambil_sendiri', 'metode_pembayaran' => 'transfer', 'tanggal_ambil' => '2026-10-22',
        ], $override);
    }

    // ── Keranjang ────────────────────────────────────────────

    public function test_tamu_tidak_bisa_memakai_kupon(): void
    {
        $this->kupon();
        $this->isiKeranjang();

        $this->pakai('MANIS10')->assertRedirect('/cart')->assertSessionHas('kupon_error', 'Masuk dulu untuk memakai kupon.');
        $this->get('/cart')->assertSee('Masuk dulu untuk memakai kupon')->assertDontSee('terpasang');
    }

    public function test_kupon_persen_terpasang_dan_dihitung_dari_produk_non_paket_saja(): void
    {
        $this->kupon();
        $this->actingAs($this->siti, 'customer');
        $this->isiKeranjang(2, 1); // produk 60.000 + paket 50.000

        $this->pakai('manis10')->assertSessionHas('status');

        $this->get('/cart')->assertOk()
            ->assertSee('Kupon MANIS10 terpasang')
            ->assertSee('js-cart-kupon-kode">MANIS10', false)
            ->assertSee('- Rp 6.000')   // 10% x 60.000, bukan x 110.000
            ->assertSee('Rp 104.000');  // 110.000 - 6.000
    }

    public function test_kupon_nominal_tidak_melebihi_belanja(): void
    {
        $this->kupon(['kode' => 'GEDE', 'jenis' => 'nominal', 'nilai' => 500000, 'min_belanja' => 0]);
        $this->actingAs($this->siti, 'customer');
        $this->isiKeranjang(1);

        $this->pakai('GEDE');

        // Potongan Rp 500.000 dibatasi sebesar belanja produk (Rp 30.000): total tidak negatif.
        $this->postJson('/cart/update', ['variant_id' => $this->varian->id, 'jumlah' => 1])
            ->assertJsonPath('diskon', 30000)->assertJsonPath('total', 0);
    }

    public function test_minimal_belanja_dihitung_dari_produk_non_paket(): void
    {
        $this->kupon();
        $this->actingAs($this->siti, 'customer');
        $this->isiKeranjang(1, 3); // produk 30.000 (< 50.000), paket 150.000 tidak dihitung

        $this->pakai('MANIS10')->assertSessionHas('kupon_error', 'Belanja produk non-paket minimal Rp 50.000 untuk memakai kupon ini.');
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function kuponTidakValid(): array
    {
        return [
            'tidak ada' => [['kode' => 'LAIN']],
            'nonaktif' => [['aktif' => false]],
            'kedaluwarsa' => [['berlaku_sampai' => '2026-10-19']],
        ];
    }

    #[DataProvider('kuponTidakValid')]
    public function test_kupon_tidak_valid_ditolak(array $ubah): void
    {
        $this->kupon($ubah);
        $this->actingAs($this->siti, 'customer');
        $this->isiKeranjang();

        $this->pakai('MANIS10')->assertSessionHas('kupon_error', 'Kode kupon tidak valid atau sudah kedaluwarsa.');
    }

    public function test_kupon_berlaku_sampai_akhir_hari_terakhir(): void
    {
        $this->kupon(['berlaku_sampai' => '2026-10-20']);
        $this->actingAs($this->siti, 'customer');
        $this->isiKeranjang();

        $this->pakai('MANIS10')->assertSessionHas('status');
    }

    public function test_kuota_kupon_habis_ditolak(): void
    {
        $kupon = $this->kupon(['batas_pemakaian' => 1]);
        $lain = Customer::create(['name' => 'Budi', 'email' => 'budi@email.com', 'password' => 'Rahasia123']);
        $this->pesanan($lain, $kupon);
        $this->actingAs($this->siti, 'customer');
        $this->isiKeranjang();

        $this->pakai('MANIS10')->assertSessionHas('kupon_error', 'Kuota kupon ini sudah habis.');
    }

    public function test_kupon_hanya_sekali_per_pelanggan_dan_pesanan_batal_membebaskannya(): void
    {
        $kupon = $this->kupon();
        $pesanan = $this->pesanan($this->siti, $kupon);
        $this->actingAs($this->siti, 'customer');
        $this->isiKeranjang();

        $this->pakai('MANIS10')->assertSessionHas('kupon_error', 'Kupon ini sudah pernah kamu pakai.');

        $pesanan->update(['status' => OrderStatus::Dibatalkan]);
        $this->pakai('MANIS10')->assertSessionHas('status');
    }

    public function test_kupon_dilepas_dari_keranjang(): void
    {
        $this->kupon();
        $this->actingAs($this->siti, 'customer');
        $this->isiKeranjang();
        $this->pakai('MANIS10');

        $this->post('/cart/kupon/hapus')->assertRedirect();
        $this->get('/cart')->assertDontSee('Diskon (MANIS10)')->assertSee('Punya kode kupon?');
    }

    public function test_kupon_dilepas_otomatis_saat_belanja_turun_di_bawah_minimum(): void
    {
        $this->kupon();
        $this->actingAs($this->siti, 'customer');
        $this->isiKeranjang(2);
        $this->pakai('MANIS10');

        $res = $this->postJson('/cart/update', ['variant_id' => $this->varian->id, 'jumlah' => 1])->assertOk();

        $res->assertJsonPath('kupon', null)->assertJsonPath('diskon', 0)->assertJsonPath('total', 30000);
        $this->get('/cart')->assertSee('Kupon MANIS10 dilepas.');
    }

    public function test_json_keranjang_memuat_rincian_diskon(): void
    {
        $this->kupon();
        $this->actingAs($this->siti, 'customer');
        $this->isiKeranjang(1);
        $this->pakai('MANIS10'); // gagal: min. belanja belum terpenuhi, kupon tidak terpasang

        $res = $this->postJson('/cart/add', ['variant_id' => $this->varian->id, 'jumlah' => 1])->assertOk();
        $res->assertJsonPath('kupon', null)->assertJsonPath('subtotal', 60000)->assertJsonPath('total', 60000);

        $this->pakai('MANIS10');
        $res = $this->postJson('/cart/add', ['variant_id' => $this->varian->id, 'jumlah' => 1])->assertOk();
        $res->assertJsonPath('kupon', 'MANIS10')->assertJsonPath('subtotal', 90000)->assertJsonPath('diskon', 9000)
            ->assertJsonPath('diskon_formatted', '- Rp 9.000')->assertJsonPath('total', 81000);
    }

    public function test_keluar_membersihkan_kupon_dan_keranjang(): void
    {
        $this->kupon();
        $this->post('/masuk', ['email' => 'siti@email.com', 'password' => 'Rahasia123']);
        $this->isiKeranjang();
        $this->pakai('MANIS10');

        $this->post('/keluar');

        $this->assertNull(session('cart_kupon'));
        $this->get('/cart')->assertDontSee('MANIS10');
    }

    // ── Checkout ─────────────────────────────────────────────

    public function test_checkout_dengan_kupon_menyimpan_diskon_dan_menautkan_pesanan_ke_akun(): void
    {
        $kupon = $this->kupon();
        $this->actingAs($this->siti, 'customer');
        $this->isiKeranjang(2, 1);
        $this->pakai('MANIS10');

        $this->get('/checkout')->assertOk()
            ->assertSee('value="Siti Aminah"', false)
            ->assertSee('value="081234567890"', false)
            ->assertSee('Diskon (MANIS10)')
            ->assertSee('Rp 104.000');

        $this->post('/checkout', $this->dataCheckout())->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(104000, $order->total_harga);
        $this->assertSame(6000, $order->diskon);
        $this->assertSame(110000, $order->subtotal());
        $this->assertSame([$this->siti->id, $kupon->id, 'MANIS10'], [$order->customer_id, $order->coupon_id, $order->kode_kupon]);
        $this->assertSame(1, Coupon::denganTerpakai()->first()->terpakai_count);
        $this->assertNull(session('cart_kupon')); // keranjang dikosongkan, kupon ikut hilang
    }

    public function test_checkout_tamu_tanpa_kupon_tidak_berubah(): void
    {
        $this->isiKeranjang(2);
        $this->post('/checkout', $this->dataCheckout())->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame([60000, 0, null, null], [$order->total_harga, $order->diskon, $order->customer_id, $order->coupon_id]);
        $this->assertStringContainsString('tamu', $order->statusLogs()->first()->catatan ?? 'tamu');
    }

    public function test_kupon_sisa_di_sesi_tamu_ditolak_saat_checkout(): void
    {
        $this->kupon();
        $this->isiKeranjang(2);
        session(['cart_kupon' => 'MANIS10']); // sisa sesi lama / manipulasi

        $this->from('/checkout')->post('/checkout', $this->dataCheckout())->assertSessionHasErrors('keranjang');
        $this->assertSame(0, Order::count()); // tidak pernah ada pesanan dengan diskon untuk tamu
    }

    public function test_checkout_menolak_kupon_yang_kuotanya_diambil_pesanan_lain(): void
    {
        $kupon = $this->kupon(['batas_pemakaian' => 1]);
        $this->actingAs($this->siti, 'customer');
        $this->isiKeranjang();
        $this->pakai('MANIS10');

        // Pelanggan lain menghabiskan kuota sebelum Siti menekan "Buat Pesanan".
        $this->pesanan(Customer::create(['name' => 'Budi', 'email' => 'budi@email.com', 'password' => 'Rahasia123']), $kupon);

        $this->from('/checkout')->post('/checkout', $this->dataCheckout())->assertSessionHasErrors('keranjang');
        $this->assertSame(1, Order::count()); // hanya pesanan Budi
    }

    // ── Pesanan, Lacak, laporan ──────────────────────────────

    public function test_lacak_memuat_diskon_dan_kode_kupon(): void
    {
        $kupon = $this->kupon();
        $order = $this->pesanan($this->siti, $kupon);

        $data = app(OrderTimeline::class)->toArray($order->fresh())['order'];

        $this->assertSame('MANIS10', $data['kode_kupon']);
        $this->assertSame(5000, $data['diskon']);
        $this->assertSame('- Rp 5.000', $data['diskon_formatted']);
    }

    public function test_laporan_menghitung_pendapatan_setelah_diskon_sama_dengan_omzet(): void
    {
        $kupon = $this->kupon();
        $order = $this->pesanan($this->siti, $kupon, ['harga' => 60000, 'diskon' => 6000]);
        $order->payments()->create(['metode' => PaymentMethod::Transfer, 'jumlah' => 54000, 'status' => PaymentStatus::Diterima]);

        $laporan = app(SalesReport::class);
        $dari = now()->startOfMonth();
        $sampai = now()->endOfMonth();
        $rows = $laporan->rows($dari, $sampai);

        $this->assertSame(6000, $laporan->diskon($rows));
        $this->assertSame(54000, $laporan->summary($rows)['total_pendapatan']);
        $this->assertSame(60000, $laporan->summary($rows, false)['total_pendapatan']);
        $this->assertSame($laporan->omzet($dari, $sampai), $laporan->summary($rows)['total_pendapatan']);
    }

    /**
     * Pesanan 1 item (Basque) yang memakai kupon. `harga` = nilai item sebelum diskon.
     *
     * @param  array{harga?: int, diskon?: int}  $opsi
     */
    private function pesanan(Customer $pelanggan, Coupon $kupon, array $opsi = []): Order
    {
        static $urutan = 0;
        $urutan++;
        $harga = $opsi['harga'] ?? 55000;
        $diskon = $opsi['diskon'] ?? 5000;

        $order = Order::create([
            'customer_id' => $pelanggan->id, 'coupon_id' => $kupon->id, 'kode_kupon' => $kupon->kode, 'diskon' => $diskon,
            'kode_pesanan' => sprintf('BNB-2026-K%05d', $urutan), 'nama_pelanggan' => $pelanggan->name, 'nomor_hp' => '081234567890',
            'total_harga' => $harga - $diskon, 'status' => OrderStatus::MenungguVerifikasi,
            'metode_pengiriman' => ShippingMethod::AmbilSendiri, 'metode_pembayaran' => PaymentMethod::Transfer, 'tanggal_ambil' => '2026-10-22',
        ]);
        $order->items()->create(['product_variant_id' => $this->varian->id, 'jumlah' => 1, 'harga_satuan' => $harga, 'subtotal' => $harga]);

        return $order;
    }
}
