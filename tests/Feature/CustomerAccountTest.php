<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ShippingMethod;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\CustomerResetPassword;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Akun pelanggan opsional: daftar, masuk, keluar, profil, riwayat, Kupon Saya, dan reset password.
 */
class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->travelTo(CarbonImmutable::parse('2026-10-20 10:00:00'));
    }

    private function pelanggan(array $override = []): Customer
    {
        return Customer::create(array_merge([
            'name' => 'Siti Aminah', 'email' => 'siti@email.com', 'phone' => '081234567890', 'password' => 'Rahasia123',
        ], $override));
    }

    private function pesanan(Customer $customer, array $override = []): Order
    {
        static $urutan = 0;
        $urutan++;

        return Order::create(array_merge([
            'customer_id' => $customer->id, 'kode_pesanan' => sprintf('BNB-2026-T%05d', $urutan),
            'nama_pelanggan' => $customer->name, 'nomor_hp' => '081234567890', 'total_harga' => 50000,
            'status' => OrderStatus::MenungguVerifikasi, 'metode_pengiriman' => ShippingMethod::AmbilSendiri,
            'metode_pembayaran' => PaymentMethod::Transfer, 'tanggal_ambil' => '2026-10-22',
        ], $override));
    }

    // ── Daftar ───────────────────────────────────────────────

    public function test_daftar_membuat_akun_dan_langsung_masuk(): void
    {
        $this->post('/daftar', [
            'name' => 'Siti Aminah', 'email' => 'Siti@Email.com', 'password' => 'Rahasia123', 'setuju' => '1',
        ])->assertRedirect('/daftar/berhasil');

        $customer = Customer::sole();
        $this->assertSame('siti@email.com', $customer->email); // email dinormalisasi
        $this->assertTrue(Hash::check('Rahasia123', $customer->password));
        $this->assertAuthenticatedAs($customer, 'customer');
        $this->get('/daftar/berhasil')->assertOk()->assertSee('Akun berhasil dibuat!');
    }

    public function test_validasi_daftar(): void
    {
        $this->pelanggan();

        $this->post('/daftar', ['name' => '', 'email' => 'bukan-email', 'password' => 'pendek', 'setuju' => ''])
            ->assertSessionHasErrors(['name', 'email', 'password', 'setuju']);

        $this->post('/daftar', ['name' => 'Budi', 'email' => 'siti@email.com', 'password' => 'Rahasia123', 'setuju' => '1'])
            ->assertSessionHasErrors(['email' => 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.']);

        // Password wajib huruf dan angka.
        $this->post('/daftar', ['name' => 'Budi', 'email' => 'budi@email.com', 'password' => 'hanyahuruf', 'setuju' => '1'])
            ->assertSessionHasErrors(['password' => 'Password minimal 8 karakter dan mengandung huruf serta angka.']);

        $this->assertDatabaseCount('customers', 1);
    }

    // ── Masuk & keluar ───────────────────────────────────────

    public function test_masuk_berhasil_dan_keranjang_tetap_tersimpan(): void
    {
        $this->pelanggan();
        $varian = Product::create(['nama' => 'Basque', 'harga' => 20000])->variants()->create(['nama_varian' => 'Original', 'stok' => 5, 'harga_tambahan' => 0]);
        $this->postJson('/cart/add', ['variant_id' => $varian->id, 'jumlah' => 2])->assertOk();

        $this->get('/masuk')->assertOk()->assertSee('Lanjutkan pesananmu.');
        $this->post('/masuk', ['email' => 'siti@email.com', 'password' => 'Rahasia123'])->assertRedirect('/');

        $this->assertAuthenticated('customer');
        $this->getJson('/cart')->assertOk(); // keranjang masih ada
        $this->get('/cart')->assertSee('Basque');
        $this->get('/')->assertSee('Halo, Siti');
    }

    public function test_masuk_salah_password_ditolak(): void
    {
        $this->pelanggan();

        $this->post('/masuk', ['email' => 'siti@email.com', 'password' => 'salah-salah'])
            ->assertSessionHasErrors(['password' => 'Email atau password salah. Silakan coba lagi.']);
        $this->assertGuest('customer');
    }

    public function test_lanjut_hanya_menerima_tujuan_dari_daftar_putih(): void
    {
        $this->pelanggan();

        $this->get('/masuk?lanjut=cart');
        $this->post('/masuk', ['email' => 'siti@email.com', 'password' => 'Rahasia123'])->assertRedirect('/cart');

        $this->post('/keluar');
        $this->get('/masuk?lanjut=https://evil.example');
        $this->post('/masuk', ['email' => 'siti@email.com', 'password' => 'Rahasia123'])->assertRedirect('/');
    }

    public function test_keluar_mengakhiri_sesi_pelanggan(): void
    {
        $this->actingAs($this->pelanggan(), 'customer')->post('/keluar')->assertRedirect('/');

        $this->assertGuest('customer');
    }

    public function test_pelanggan_yang_sudah_masuk_dialihkan_dari_halaman_masuk_dan_daftar(): void
    {
        $this->actingAs($this->pelanggan(), 'customer');

        $this->get('/masuk')->assertRedirect('/');
        $this->get('/daftar')->assertRedirect('/');
    }

    public function test_tamu_yang_membuka_area_akun_dialihkan_ke_masuk(): void
    {
        foreach (['/akun/profil', '/akun/riwayat', '/akun/kupon'] as $url) {
            $this->get($url)->assertRedirect('/masuk');
        }
    }

    public function test_akun_pelanggan_tidak_bisa_masuk_ke_area_internal(): void
    {
        // Masuk lewat form (bukan actingAs) agar guard default tetap 'web', seperti di aplikasi sungguhan.
        $this->pelanggan();
        $this->post('/masuk', ['email' => 'siti@email.com', 'password' => 'Rahasia123']);
        $this->assertAuthenticated('customer');

        $this->get('/internal/dashboard')->assertRedirect('/login');
        $this->get('/koordinator/dashboard')->assertRedirect('/login');
    }

    public function test_user_internal_tidak_dianggap_pelanggan(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Koordinator)->create());

        $this->get('/akun/profil')->assertRedirect('/masuk');
    }

    // ── Profil ───────────────────────────────────────────────

    public function test_profil_menampilkan_dan_menyimpan_nama_serta_nomor_hp(): void
    {
        $customer = $this->pelanggan();

        $this->actingAs($customer, 'customer')->get('/akun/profil')->assertOk()->assertSee('Siti Aminah')->assertSee('siti@email.com');

        $this->put('/akun/profil', ['name' => 'Siti A.', 'phone' => '0812-9999-0000', 'email' => 'lain@email.com'])
            ->assertRedirect('/akun/profil');

        $customer->refresh();
        $this->assertSame(['Siti A.', '081299990000', 'siti@email.com'], [$customer->name, $customer->phone, $customer->email]);
    }

    public function test_validasi_profil(): void
    {
        $this->actingAs($this->pelanggan(), 'customer')
            ->put('/akun/profil', ['name' => '', 'phone' => '12345'])
            ->assertSessionHasErrors(['name', 'phone']);
    }

    // ── Riwayat ──────────────────────────────────────────────

    public function test_riwayat_hanya_memuat_pesanan_milik_pelanggan(): void
    {
        $siti = $this->pelanggan();
        $budi = $this->pelanggan(['name' => 'Budi', 'email' => 'budi@email.com']);
        $milik = $this->pesanan($siti);
        $orang = $this->pesanan($budi);
        $this->pesanan(Customer::create(['name' => 'X', 'email' => 'x@email.com', 'password' => 'Rahasia123']))->update(['customer_id' => null]);

        $this->actingAs($siti, 'customer')->get('/akun/riwayat')->assertOk()
            ->assertSee($milik->kode_pesanan)
            ->assertDontSee($orang->kode_pesanan);
    }

    public function test_riwayat_kosong(): void
    {
        $this->actingAs($this->pelanggan(), 'customer')->get('/akun/riwayat')->assertSee('Kamu belum punya pesanan');
    }

    public function test_pelanggan_membuka_pesanannya_sendiri_dari_lacak_tanpa_nomor_hp(): void
    {
        $siti = $this->pelanggan();
        $milik = $this->pesanan($siti);
        $orang = $this->pesanan($this->pelanggan(['email' => 'budi@email.com']));

        $this->actingAs($siti, 'customer')->get('/lacak?kode='.$milik->kode_pesanan)->assertOk()->assertSee('BB_TRACK_PRELOAD', false);
        // Pesanan orang lain tidak dibuka otomatis.
        $this->get('/lacak?kode='.$orang->kode_pesanan)->assertOk()->assertDontSee('BB_TRACK_PRELOAD', false);
        // Setelah dibuka, halaman pembayarannya boleh diakses pemilik.
        $this->get("/checkout/{$milik->kode_pesanan}/pembayaran")->assertOk();
    }

    // ── Kupon Saya ───────────────────────────────────────────

    public function test_kupon_saya_menampilkan_status_per_pelanggan(): void
    {
        $siti = $this->pelanggan();
        $baru = Coupon::create(['kode' => 'MANIS10', 'jenis' => 'persen', 'nilai' => 10, 'min_belanja' => 50000, 'berlaku_sampai' => '2026-12-31', 'batas_pemakaian' => 0, 'aktif' => true]);
        $dipakai = Coupon::create(['kode' => 'HEMAT15K', 'jenis' => 'nominal', 'nilai' => 15000, 'min_belanja' => 0, 'berlaku_sampai' => '2026-12-31', 'batas_pemakaian' => 0, 'aktif' => true]);
        Coupon::create(['kode' => 'RAME20', 'jenis' => 'persen', 'nilai' => 20, 'min_belanja' => 0, 'berlaku_sampai' => '2026-10-01', 'batas_pemakaian' => 0, 'aktif' => true]);
        Coupon::create(['kode' => 'NEWBIE5', 'jenis' => 'persen', 'nilai' => 5, 'min_belanja' => 0, 'berlaku_sampai' => '2027-01-31', 'batas_pemakaian' => 0, 'aktif' => false]);
        $this->pesanan($siti, ['coupon_id' => $dipakai->id, 'kode_kupon' => 'HEMAT15K', 'diskon' => 15000]);

        $this->actingAs($siti, 'customer')->get('/akun/kupon')->assertOk()
            ->assertSeeInOrder(['MANIS10', 'Tersedia', 'HEMAT15K', 'Sudah dipakai', 'RAME20', 'Kedaluwarsa'])
            ->assertDontSee('NEWBIE5');

        $this->assertSame($baru->id, Coupon::where('kode', 'MANIS10')->value('id'));
    }

    // ── Lupa & reset password ────────────────────────────────

    public function test_lupa_password_mengirim_email_dan_responsnya_sama_untuk_email_tak_dikenal(): void
    {
        Notification::fake();
        $customer = $this->pelanggan();

        $this->post('/lupa-password', ['email' => 'siti@email.com'])->assertSessionHas('status');
        Notification::assertSentTo($customer, CustomerResetPassword::class);

        Notification::fake();
        $this->post('/lupa-password', ['email' => 'tidak-ada@email.com'])->assertSessionHas('status');
        Notification::assertNothingSent();
    }

    public function test_reset_password_dengan_token_valid(): void
    {
        $customer = $this->pelanggan();
        $token = Password::broker('customers')->createToken($customer);

        $this->get("/reset-password/{$token}?email=siti@email.com")->assertOk()->assertSee('Buat password baru.');

        $this->post('/reset-password', [
            'token' => $token, 'email' => 'siti@email.com', 'password' => 'PasswordBaru1', 'password_confirmation' => 'PasswordBaru1',
        ])->assertRedirect('/masuk');

        $this->assertTrue(Hash::check('PasswordBaru1', $customer->fresh()->password));
        $this->post('/masuk', ['email' => 'siti@email.com', 'password' => 'PasswordBaru1'])->assertRedirect('/');
    }

    public function test_reset_password_dengan_token_salah_ditolak(): void
    {
        $this->pelanggan();

        $this->post('/reset-password', [
            'token' => 'token-palsu', 'email' => 'siti@email.com', 'password' => 'PasswordBaru1', 'password_confirmation' => 'PasswordBaru1',
        ])->assertSessionHasErrors('email');
    }
}
