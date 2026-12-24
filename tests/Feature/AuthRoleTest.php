<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthRoleTest extends TestCase
{
    use RefreshDatabase;

    private const DASHBOARDS = ['/admin/dashboard', '/koordinator/dashboard', '/staf/dashboard'];

    public function test_tamu_diarahkan_ke_login_saat_membuka_dashboard(): void
    {
        foreach (self::DASHBOARDS as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_halaman_login_internal_dapat_dibuka_tanpa_tautan_registrasi(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk Panel Internal.')
            ->assertSee('Lupa password?')
            ->assertDontSee('Daftar sekarang');
    }

    public function test_registrasi_publik_dan_dashboard_pelanggan_tidak_ada(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'X', 'email' => 'x@example.com'])->assertNotFound();
        $this->get('/pelanggan/dashboard')->assertNotFound();
    }

    /**
     * @return array<string, array{UserRole, string}>
     */
    public static function loginPerRole(): array
    {
        return [
            'admin' => [UserRole::Admin, '/admin/dashboard'],
            'koordinator' => [UserRole::Koordinator, '/internal/dashboard'],
            'staf' => [UserRole::Staf, '/staf/dashboard'],
        ];
    }

    #[DataProvider('loginPerRole')]
    public function test_login_mengarahkan_ke_dashboard_sesuai_role(UserRole $role, string $dashboard): void
    {
        $user = User::factory()->role($role)->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect($dashboard);

        $this->assertAuthenticatedAs($user);
        $halaman = $this->get($dashboard)->assertOk();

        match ($role) {
            UserRole::Admin => $halaman->assertSee('Selamat datang, Admin.')->assertSee('Yang bisa kamu atur'),
            UserRole::Koordinator => $halaman->assertSee('Ringkasan Bisnis'),
            UserRole::Staf => $halaman->assertSee('Selamat datang, Staf.')->assertSee('Alur kerja staf'),
        };
    }

    /**
     * Matriks hak akses: Admin hanya kelola pengguna; Koordinator juga boleh panel Staf; [role, url, status].
     *
     * @return array<string, array{UserRole, string, int}>
     */
    public static function matriksAkses(): array
    {
        return [
            'admin → admin' => [UserRole::Admin, '/admin/dashboard', 200],
            'admin → koordinator' => [UserRole::Admin, '/koordinator/dashboard', 403],
            'admin → staf' => [UserRole::Admin, '/staf/dashboard', 403],
            'koordinator → admin' => [UserRole::Koordinator, '/admin/dashboard', 403],
            'koordinator → koordinator (dialihkan ke dashboard)' => [UserRole::Koordinator, '/koordinator/dashboard', 302],
            'koordinator → staf' => [UserRole::Koordinator, '/staf/dashboard', 200],
            'staf → admin' => [UserRole::Staf, '/admin/dashboard', 403],
            'staf → koordinator' => [UserRole::Staf, '/koordinator/dashboard', 403],
            'staf → staf' => [UserRole::Staf, '/staf/dashboard', 200],
        ];
    }

    #[DataProvider('matriksAkses')]
    public function test_matriks_hak_akses_dashboard(UserRole $role, string $url, int $status): void
    {
        $this->actingAs(User::factory()->role($role)->create())
            ->get($url)
            ->assertStatus($status);
    }

    public function test_koordinator_tetap_boleh_membuka_halaman_panel_staf(): void
    {
        $koordinator = User::factory()->role(UserRole::Koordinator)->create();

        // Tugas Staf boleh dikerjakan Koordinator (hak akses), walau menunya mengikuti desain (tanpa pengalih panel).
        $this->actingAs($koordinator)
            ->get('/staf/dashboard')
            ->assertOk()
            ->assertSee('Alur kerja staf');
    }

    public function test_admin_hanya_mengelola_pengguna_bukan_data_penjualan(): void
    {
        $this->assertFalse(UserRole::Admin->bolehOperasional());
        $this->assertTrue(UserRole::Koordinator->bolehOperasional());
        $this->assertTrue(UserRole::Staf->bolehOperasional());
        $this->assertSame('admin.dashboard', UserRole::Admin->dashboardRoute());
    }

    /**
     * Menu sesuai desain: Admin = Panel · Kelola; Koordinator = Dashboard · Pesanan · Laporan · Kelola; Staf = Panel · Antrean.
     *
     * @return array<string, array{UserRole, list<string>, list<string>}>
     */
    public static function menuPerRole(): array
    {
        return [
            'admin' => [UserRole::Admin, ['Panel', 'Kelola'], ['Dashboard', 'Pesanan', 'Laporan', 'Antrean']],
            'koordinator' => [UserRole::Koordinator, ['Dashboard', 'Pesanan', 'Laporan', 'Kelola'], ['Panel', 'Antrean']],
            'staf' => [UserRole::Staf, ['Panel', 'Antrean'], ['Dashboard', 'Pesanan', 'Laporan', 'Kelola']],
        ];
    }

    /**
     * @param  list<string>  $tampil
     * @param  list<string>  $tersembunyi
     */
    #[DataProvider('menuPerRole')]
    public function test_navbar_menampilkan_menu_sesuai_role(UserRole $role, array $tampil, array $tersembunyi): void
    {
        $nav = strip_tags($this->navbarHtml(User::factory()->role($role)->create(), $role));

        foreach ($tampil as $label) {
            $this->assertStringContainsString($label, $nav);
        }
        foreach ($tersembunyi as $label) {
            $this->assertStringNotContainsString($label, $nav);
        }
    }

    /**
     * Pengaman: tautan di navbar harus selalu sinkron dengan middleware/policy route.
     * Alamat tampil di menu => bisa dibuka (200/302); tidak tampil => tidak boleh 200.
     */
    public function test_menu_navbar_sinkron_dengan_hak_akses_route(): void
    {
        $alamat = ['/internal/dashboard', '/internal/pesanan', '/internal/laporan', '/internal/produk', '/internal/paket',
            '/internal/kategori', '/internal/banner', '/internal/kupon', '/internal/kuota', '/internal/pengguna'];

        foreach (UserRole::cases() as $role) {
            $user = User::factory()->role($role)->create();
            $nav = $this->navbarHtml($user, $role);

            foreach ($alamat as $url) {
                $tampil = str_contains($nav, 'href="'.url($url).'"');
                $status = $this->actingAs($user)->get($url)->getStatusCode();

                $tampil
                    ? $this->assertContains($status, [200, 302], "{$role->value}: menu {$url} tampil tetapi status {$status}")
                    : $this->assertNotSame(200, $status, "{$role->value}: {$url} tidak ada di menu tetapi bisa dibuka");
            }
        }
    }

    /**
     * Ambil HTML elemen <nav> saja dari dashboard milik user, agar teks di isi halaman
     * (mis. label panel) tidak ikut terhitung sebagai menu.
     */
    private function navbarHtml(User $user, UserRole $role): string
    {
        $html = $this->actingAs($user)->get(route($role->dashboardRoute()))->assertOk()->getContent();

        $this->assertSame(1, preg_match('#<nav\b.*?</nav>#s', $html, $match), 'Elemen <nav> tidak ditemukan.');

        return $match[0];
    }

    public function test_password_salah_ditolak_dengan_pesan(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'salah-total'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email' => 'Email atau password salah.']);

        $this->assertGuest();
    }

    public function test_login_memvalidasi_input(): void
    {
        $this->from('/login')
            ->post('/login', ['email' => 'bukan-email', 'password' => ''])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_login_dibatasi_5_kali_per_menit(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
        }

        // Sesuai desain: kembali ke form dengan pesan (bukan halaman 429), dan login yang benar pun ditahan.
        $this->from('/login')
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['throttle' => 'Terlalu banyak percobaan. Coba lagi nanti.']);
        $this->assertGuest();
    }

    public function test_user_login_yang_membuka_halaman_login_diarahkan_ke_dashboardnya(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Koordinator)->create())
            ->get('/login')
            ->assertRedirect('/internal/dashboard');
    }

    public function test_logout(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Staf)->create())
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->get('/staf/dashboard')->assertRedirect('/login');
    }
}
