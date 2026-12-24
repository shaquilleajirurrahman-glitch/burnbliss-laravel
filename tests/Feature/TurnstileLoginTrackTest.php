<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ShippingMethod;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Turnstile di Login dan Lacak Pesanan (rule dipakai bersama dengan Checkout).
 * Cloudflare selalu di-mock dengan Http::fake: test tidak butuh browser maupun jaringan.
 */
class TurnstileLoginTrackTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    protected function setUp(): void
    {
        parent::setUp();

        // phpunit.xml mengosongkan kunci (mem-bypass Turnstile). Di sini sengaja diaktifkan dan di-mock.
        config([
            'services.turnstile.site_key' => '1x00000000000000000000AA',
            'services.turnstile.secret_key' => 'rahasia-uji',
        ]);
    }

    private function pesanan(): Order
    {
        $order = Order::create([
            'kode_pesanan' => 'BNB-2026-TRK001',
            'nama_pelanggan' => 'Sinta Wijaya',
            'nomor_hp' => '081234567890',
            'total_harga' => 46000,
            'status' => OrderStatus::Dikonfirmasi,
            'metode_pengiriman' => ShippingMethod::AmbilSendiri,
            'metode_pembayaran' => PaymentMethod::Transfer,
            'tanggal_ambil' => '2026-10-22',
        ]);
        $order->payments()->create(['metode' => PaymentMethod::Transfer, 'jumlah' => 46000, 'status' => PaymentStatus::Diterima]);

        return $order;
    }

    // ── Login ────────────────────────────────────────────────

    public function test_halaman_login_menampilkan_widget_turnstile(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('class="cf-turnstile"', false)
            ->assertSee('data-sitekey="1x00000000000000000000AA"', false)
            ->assertSee('data-action="login"', false)
            ->assertSee('challenges.cloudflare.com/turnstile/v0/api.js', false);
    }

    public function test_login_dengan_token_valid_berhasil_dan_token_dikirim_ke_cloudflare(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => true])]);
        $user = User::factory()->role(UserRole::Koordinator)->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password', 'cf-turnstile-response' => 'token-login'])
            ->assertRedirect('/internal/dashboard');

        $this->assertAuthenticatedAs($user);
        Http::assertSent(fn (Request $request) => $request->url() === self::VERIFY_URL
            && $request['secret'] === 'rahasia-uji'
            && $request['response'] === 'token-login');
    }

    public function test_login_ditolak_jika_turnstile_gagal_walau_email_dan_password_benar(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => false, 'error-codes' => ['timeout-or-duplicate']])]);
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'password', 'cf-turnstile-response' => 'token-basi'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['cf-turnstile-response']);

        $this->assertGuest();
    }

    public function test_login_tanpa_token_ditolak_tanpa_memanggil_cloudflare(): void
    {
        Http::fake();
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['cf-turnstile-response' => 'Selesaikan verifikasi keamanan terlebih dulu.']);

        Http::assertNothingSent();
        $this->assertGuest();
    }

    public function test_pesan_gagal_turnstile_tampil_di_halaman_login_sebagai_teks_dan_toast(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => false])]);
        $user = User::factory()->create();

        $response = $this->followingRedirects()
            ->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'password', 'cf-turnstile-response' => 'x'])
            ->assertOk()
            ->assertSee(\App\Support\Turnstile::PESAN_GAGAL, false);

        // Toast error tampil tepat satu kali (tidak ganda).
        $this->assertSame(1, substr_count($response->getContent(), 'class="toast bb-toast align-items-center border-0 bb-toast-error'));
    }

    public function test_login_dengan_password_salah_tetap_memberi_pesan_biasa_setelah_turnstile_lolos(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => true])]);
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'salah', 'cf-turnstile-response' => 'ok'])
            ->assertSessionHasErrors(['email' => 'Email atau password salah.'])
            ->assertSessionDoesntHaveErrors(['cf-turnstile-response']);
    }

    public function test_input_login_tidak_valid_tidak_menghabiskan_token(): void
    {
        Http::fake();

        $this->from('/login')
            ->post('/login', ['email' => 'bukan-email', 'password' => '', 'cf-turnstile-response' => 'token'])
            ->assertSessionHasErrors(['email', 'password']);

        Http::assertNothingSent();
    }

    public function test_login_dilewati_tanpa_secret_key_di_luar_production(): void
    {
        config(['services.turnstile.secret_key' => null, 'services.turnstile.site_key' => null]);
        Http::fake();
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();

        $this->assertAuthenticatedAs($user);
        Http::assertNothingSent();
    }

    // ── Lacak Pesanan ────────────────────────────────────────

    public function test_halaman_lacak_menampilkan_widget_turnstile(): void
    {
        $this->get('/lacak')
            ->assertOk()
            ->assertSee('class="cf-turnstile"', false)
            ->assertSee('data-action="lacak"', false);
    }

    public function test_lacak_dengan_token_valid_mengembalikan_timeline(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => true])]);
        $this->pesanan();

        $this->postJson('/lacak/cari', [
            'kode' => 'bnb-2026-trk001',
            'nomor_hp' => '0812-3456-7890',
            'cf-turnstile-response' => 'token-lacak',
        ])
            ->assertOk()
            ->assertJsonPath('order.kode', 'BNB-2026-TRK001')
            ->assertJsonStructure(['order', 'timeline']);

        Http::assertSent(fn (Request $request) => $request['response'] === 'token-lacak');
    }

    public function test_lacak_ditolak_422_jika_turnstile_gagal(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => false])]);
        $this->pesanan();

        $this->postJson('/lacak/cari', ['kode' => 'BNB-2026-TRK001', 'nomor_hp' => '081234567890', 'cf-turnstile-response' => 'basi'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['cf-turnstile-response'])
            ->assertJsonPath('message', \App\Support\Turnstile::PESAN_GAGAL);
    }

    public function test_lacak_tanpa_token_ditolak_422_tanpa_memanggil_cloudflare(): void
    {
        Http::fake();
        $this->pesanan();

        $this->postJson('/lacak/cari', ['kode' => 'BNB-2026-TRK001', 'nomor_hp' => '081234567890'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.cf-turnstile-response.0', 'Selesaikan verifikasi keamanan terlebih dulu.');

        Http::assertNothingSent();
    }

    public function test_lacak_kode_atau_hp_salah_tetap_404_setelah_turnstile_lolos(): void
    {
        Http::fake([self::VERIFY_URL => Http::response(['success' => true])]);
        $this->pesanan();

        $this->postJson('/lacak/cari', ['kode' => 'BNB-2026-TRK001', 'nomor_hp' => '089999999999', 'cf-turnstile-response' => 'ok'])
            ->assertNotFound();
    }

    public function test_input_lacak_kosong_tidak_menghabiskan_token(): void
    {
        Http::fake();

        $this->postJson('/lacak/cari', ['kode' => '', 'nomor_hp' => '', 'cf-turnstile-response' => 'token'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kode', 'nomor_hp']);

        Http::assertNothingSent();
    }

    public function test_lacak_tanpa_kunci_turnstile_tetap_berjalan_di_luar_production(): void
    {
        config(['services.turnstile.secret_key' => null, 'services.turnstile.site_key' => null]);
        Http::fake();
        $this->pesanan();

        $this->get('/lacak')->assertOk()->assertDontSee('cf-turnstile', false);
        $this->postJson('/lacak/cari', ['kode' => 'BNB-2026-TRK001', 'nomor_hp' => '081234567890'])->assertOk();

        Http::assertNothingSent();
    }
}
