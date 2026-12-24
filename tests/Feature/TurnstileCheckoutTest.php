<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Support\Turnstile;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Cloudflare Turnstile di checkout: token diverifikasi ke API siteverify (Http::fake, tanpa jaringan).
 */
class TurnstileCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->travelTo(CarbonImmutable::parse('2026-10-20 10:00:00'));

        $product = Product::create(['nama' => 'Basque Burnt Cheesecake', 'harga' => 23000]);
        $variant = $product->variants()->create(['nama_varian' => 'Original', 'stok' => 10, 'harga_tambahan' => 0]);
        $this->postJson('/cart/add', ['variant_id' => $variant->id, 'jumlah' => 1])->assertOk();

        config([
            'services.turnstile.site_key' => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => 'rahasia-uji',
        ]);
    }

    /**
     * @param  array<string, mixed>  $override
     */
    private function checkout(array $override = [])
    {
        return $this->from('/checkout')->post('/checkout', array_merge([
            'nama_pelanggan' => 'Sinta Wijaya',
            'nomor_hp' => '0812-3456-7890',
            'metode_pengiriman' => 'ambil_sendiri',
            'metode_pembayaran' => 'transfer',
            'tanggal_ambil' => '2026-10-22',
            'cf-turnstile-response' => 'token-dari-widget',
        ], $override));
    }

    public function test_halaman_checkout_menampilkan_widget_turnstile(): void
    {
        $this->get('/checkout')
            ->assertOk()
            ->assertSee('class="cf-turnstile"', false)
            ->assertSee('data-sitekey="1x00000000000000000000AA"', false)
            ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false);
    }

    public function test_widget_tidak_tampil_jika_site_key_kosong(): void
    {
        config(['services.turnstile.site_key' => null]);

        $this->get('/checkout')->assertOk()->assertDontSee('cf-turnstile', false);
    }

    public function test_token_valid_membuat_pesanan_dan_dikirim_ke_cloudflare(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => true])]);

        $this->checkout()->assertSessionHasNoErrors();

        $this->assertDatabaseCount('orders', 1);
        Http::assertSent(fn (Request $request) => $request->url() === self::VERIFY_URL
            && $request['secret'] === 'rahasia-uji'
            && $request['response'] === 'token-dari-widget');
    }

    public function test_token_ditolak_cloudflare_mengembalikan_error_validasi_dan_tidak_membuat_pesanan(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])]);

        $this->checkout()
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors(['cf-turnstile-response']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_token_kosong_ditolak_tanpa_memanggil_cloudflare(): void
    {
        Http::fake();

        $this->checkout(['cf-turnstile-response' => ''])
            ->assertSessionHasErrors(['cf-turnstile-response' => 'Selesaikan verifikasi keamanan terlebih dulu.']);

        Http::assertNothingSent();
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_cloudflare_tidak_terjangkau_ditolak_bukan_lolos(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->checkout()->assertSessionHasErrors(['cf-turnstile-response']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_cloudflare_membalas_error_server_ditolak(): void
    {
        Http::fake([self::VERIFY_URL => Http::response('error', 500)]);

        $this->checkout()->assertSessionHasErrors(['cf-turnstile-response']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_data_form_tidak_valid_tidak_menghabiskan_token(): void
    {
        Http::fake();

        $this->checkout(['nama_pelanggan' => ''])->assertSessionHasErrors(['nama_pelanggan']);

        Http::assertNothingSent();
    }

    public function test_tanpa_secret_key_dilewati_di_luar_production_tetapi_gagal_di_production(): void
    {
        config(['services.turnstile.secret_key' => null]);
        Http::fake();

        // Lingkungan test (bukan production): verifikasi dilewati sehingga pengembangan lokal tetap jalan.
        $this->assertFalse(Turnstile::aktif());
        $this->checkout(['cf-turnstile-response' => ''])->assertSessionHasNoErrors();
        $this->assertSame(1, Order::count());

        // Production tanpa kunci: tidak boleh diam-diam membuka checkout tanpa captcha.
        $this->app['env'] = 'production';
        $this->assertTrue(Turnstile::aktif());
        $this->assertFalse(Turnstile::verifikasi('token'));
        Http::assertNothingSent();
    }
}
