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
use Tests\TestCase;

/**
 * Fase 11: Admin HANYA mengurus pengguna. Pesanan, laporan, dan omzet milik Koordinator.
 */
class AdminRestrictionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $koordinator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->role(UserRole::Admin)->create();
        $this->koordinator = User::factory()->role(UserRole::Koordinator)->create();
    }

    private function pesanan(OrderStatus $status = OrderStatus::MenungguVerifikasi): Order
    {
        $order = Order::create([
            'kode_pesanan' => 'BNB-2026-ADM001',
            'nama_pelanggan' => 'Pelanggan Uji',
            'nomor_hp' => '081200000001',
            'total_harga' => 46000,
            'status' => $status,
            'metode_pengiriman' => ShippingMethod::AmbilSendiri,
            'metode_pembayaran' => PaymentMethod::Transfer,
            'tanggal_ambil' => '2026-10-22',
        ]);
        $order->payments()->create([
            'metode' => PaymentMethod::Transfer,
            'jumlah' => 46000,
            'status' => PaymentStatus::MenungguVerifikasi,
        ]);

        return $order;
    }

    public function test_admin_ditolak_di_semua_halaman_dan_aksi_pesanan(): void
    {
        $order = $this->pesanan();
        $payment = $order->payments()->first();
        $base = "/internal/pesanan/{$order->kode_pesanan}";

        $this->actingAs($this->admin);

        $this->get('/internal/pesanan')->assertForbidden();
        $this->getJson('/internal/pesanan')->assertForbidden();
        $this->getJson($base)->assertForbidden();
        $this->postJson("{$base}/verifikasi", ['keputusan' => 'terima'])->assertForbidden();
        $this->postJson("{$base}/status", ['status' => 'diproses'])->assertForbidden();
        $this->postJson("{$base}/lunas")->assertForbidden();
        $this->get("/internal/pembayaran/{$payment->id}/bukti")->assertForbidden();

        // Tidak ada perubahan data akibat percobaan Admin.
        $this->assertSame(OrderStatus::MenungguVerifikasi, $order->fresh()->status);
        $this->assertSame(PaymentStatus::MenungguVerifikasi, $payment->fresh()->status);
    }

    public function test_admin_ditolak_di_laporan_omzet_produk_dan_kuota(): void
    {
        $this->actingAs($this->admin);

        foreach (['/internal/laporan', '/internal/laporan/export', '/internal/produk', '/internal/produk/create', '/internal/kuota'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->getJson('/internal/laporan')->assertForbidden();
        $this->post('/internal/produk', ['nama' => 'X'])->assertForbidden();
        $this->post('/internal/kuota', ['tanggal' => '2026-10-26', 'kuota_maksimal' => 10])->assertForbidden();
    }

    public function test_dashboard_penjualan_untuk_admin_dialihkan_ke_pengguna(): void
    {
        // Omzet tidak pernah dirender untuk Admin: hanya redirect, tanpa konten dashboard.
        $this->actingAs($this->admin)->get('/internal/dashboard')
            ->assertRedirect('/internal/pengguna')
            ->assertDontSee('Omzet');

        // Panel Admin hanya sambutan + tautan ke Kelola Pengguna, tanpa angka penjualan.
        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->assertSee('Kelola Pengguna')->assertDontSee('Omzet');
    }

    public function test_admin_tetap_bisa_mengelola_pengguna(): void
    {
        $this->actingAs($this->admin)->get('/internal/pengguna')->assertOk();
        $this->actingAs($this->admin)->get('/internal/pengguna/create')->assertOk();

        $this->actingAs($this->admin)->post('/internal/pengguna', [
            'name' => 'Staf Baru',
            'email' => 'staf.baru@burnbliss.test',
            'role' => 'staf',
            'password' => 'password-kuat-123',
            'password_confirmation' => 'password-kuat-123',
        ])->assertRedirect();

        $this->assertDatabaseHas('users', ['email' => 'staf.baru@burnbliss.test', 'role' => 'staf']);
    }

    public function test_navbar_admin_hanya_menu_pengguna_sedangkan_koordinator_lengkap(): void
    {
        $nav = $this->actingAs($this->admin)->get('/internal/pengguna')->assertOk()->getContent();
        preg_match('#<nav\b.*?</nav>#s', $nav, $m);

        foreach (['/internal/pesanan', '/internal/laporan', '/internal/dashboard', '/internal/produk', '/internal/kuota'] as $url) {
            $this->assertStringNotContainsString($url, $m[0], "Admin tidak boleh melihat menu {$url}");
        }
        $this->assertStringContainsString('/internal/pengguna', $m[0]);

        $navKoord = $this->actingAs($this->koordinator)->get('/internal/pesanan')->assertOk()->getContent();
        foreach (['/internal/pesanan', '/internal/laporan', '/internal/dashboard', '/internal/produk', '/internal/kuota'] as $url) {
            $this->assertStringContainsString($url, $navKoord);
        }
        $this->assertStringNotContainsString('/internal/pengguna', $navKoord);
    }

    public function test_koordinator_tetap_memegang_data_penjualan(): void
    {
        $order = $this->pesanan();

        $this->actingAs($this->koordinator)->get('/internal/pesanan')->assertOk();
        $this->actingAs($this->koordinator)->get('/internal/laporan')->assertOk();
        $this->actingAs($this->koordinator)->postJson("/internal/pesanan/{$order->kode_pesanan}/verifikasi", ['keputusan' => 'terima'])->assertOk();

        $this->assertSame(OrderStatus::Dikonfirmasi, $order->fresh()->status);
    }
}
