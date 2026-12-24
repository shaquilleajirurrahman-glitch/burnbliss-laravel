<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\InternalResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Halaman info/legal, Tentang Kami, Lokasi, halaman galat (404/500/403/429), dan lupa/reset password panel internal.
 */
class InfoErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function halamanInfo(): array
    {
        return [
            'faq' => ['faq', 'Pertanyaan Umum (FAQ)'],
            'hubungi kami' => ['hubungi-kami', 'Hubungi Kami'],
            'info pengiriman' => ['info-pengiriman', 'Info Pengiriman'],
            'cara pemesanan' => ['cara-pemesanan', 'Cara Pemesanan'],
            'syarat' => ['syarat-dan-ketentuan', 'Syarat &amp; Ketentuan'],
            'privasi' => ['kebijakan-privasi', 'Kebijakan Privasi'],
            'cookie' => ['kebijakan-cookie', 'Kebijakan Cookie'],
        ];
    }

    #[DataProvider('halamanInfo')]
    public function test_halaman_info_menampilkan_judul_tanggal_dan_bagian(string $slug, string $judul): void
    {
        $this->get("/info/{$slug}")
            ->assertOk()
            ->assertSee($judul, false)
            ->assertSee('Terakhir diperbarui 21 Desember 2026');
    }

    public function test_setiap_halaman_info_punya_enam_bagian(): void
    {
        foreach (config('info-pages') as $slug => $halaman) {
            $this->assertCount(6, $halaman['bagian'], "Halaman {$slug} harus punya 6 bagian sesuai desain.");
        }
    }

    public function test_slug_info_tidak_dikenal_menampilkan_404_bergaya_desain(): void
    {
        $this->get('/info/tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Kembali ke Beranda');
    }

    public function test_tentang_kami_memuat_bahan_sorotan_dan_cara_kerja(): void
    {
        $this->get('/tentang-kami')
            ->assertOk()
            ->assertSee('id="bahan"', false)
            ->assertSee('id="cara-kerja"', false)
            ->assertSee('Elle &amp; Vire Cream Cheese &amp; Butter', false)
            ->assertSee('Pastry &amp; Sips Pairing.', false)
            ->assertSee('Packaging Kokoh + Ice Gel');
    }

    public function test_lokasi_memuat_alamat_jam_dan_tautan_peta(): void
    {
        $this->get('/lokasi')
            ->assertOk()
            ->assertSee('Mampir')
            ->assertSee('Jl. Halimun Raya No. 2, Guntur, Setiabudi, Jakarta Selatan 12980')
            ->assertSee('google.com/maps', false)
            ->assertSee('+62 812-8890-2026');
    }

    public function test_halaman_404_untuk_url_acak(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('Alamat yang kamu buka tidak ada atau sudah dipindahkan.');
    }

    public function test_halaman_403_tidak_membocorkan_pesan_internal_dan_tampil_gaya_desain(): void
    {
        $staf = User::factory()->role(UserRole::Staf)->create();

        $this->actingAs($staf)->get('/admin/dashboard')
            ->assertForbidden()
            ->assertSee('Akses ditolak')
            ->assertSee('Kamu tidak punya izin untuk membuka halaman ini.')
            ->assertDontSee('Anda tidak memiliki akses ke halaman ini.');
    }

    public function test_halaman_500_tampil_tanpa_detail_galat(): void
    {
        Route::get('/_uji-galat', fn () => throw new \RuntimeException('rahasia-internal'));

        // Debug dimatikan seperti produksi supaya yang tampil adalah halaman 500 buatan kita.
        config(['app.debug' => false]);

        $this->get('/_uji-galat')
            ->assertStatus(500)
            ->assertSee('Ada yang gosong di dapur kami')
            ->assertSee('Coba Lagi')
            ->assertDontSee('rahasia-internal');
    }

    public function test_halaman_429_dari_batas_permintaan_umum(): void
    {
        Route::get('/_uji-batas', fn () => abort(429))->middleware('web');

        $this->get('/_uji-batas')
            ->assertStatus(429)
            ->assertSee('Terlalu banyak permintaan')
            ->assertSee('Kamu terlalu sering mencoba.');
    }

    // ── Lupa & reset password panel internal ──

    public function test_halaman_lupa_password_internal_dan_tautannya_dari_login(): void
    {
        $this->get('/login')->assertSee(route('password.request'), false);

        $this->get('/login/lupa-password')
            ->assertOk()
            ->assertSee('Lupa password?')
            ->assertSee('Kirim Tautan Reset')
            ->assertSee('Panel internal');
    }

    public function test_tautan_reset_dikirim_ke_akun_internal_terdaftar(): void
    {
        Notification::fake();
        $user = User::factory()->role(UserRole::Koordinator)->create(['email' => 'koordinator@burnbliss.test']);

        $this->from('/login/lupa-password')
            ->post('/login/lupa-password', ['email' => '  Koordinator@BurnBliss.test '])
            ->assertRedirect('/login/lupa-password')
            ->assertSessionHas('status');

        Notification::assertSentTo($user, InternalResetPassword::class);
    }

    public function test_respons_sama_untuk_email_tidak_terdaftar_dan_tidak_ada_email_terkirim(): void
    {
        Notification::fake();
        User::factory()->create();

        $this->from('/login/lupa-password')
            ->post('/login/lupa-password', ['email' => 'asing@example.com'])
            ->assertRedirect('/login/lupa-password')
            ->assertSessionHas('status', 'Jika email itu terdaftar, tautan untuk membuat password baru sudah kami kirim. Cek kotak masukmu.');

        Notification::assertNothingSent();
    }

    public function test_akun_internal_yang_dihapus_tidak_menerima_tautan(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $user->delete();

        $this->post('/login/lupa-password', ['email' => $user->email]);

        Notification::assertNothingSent();
    }

    public function test_email_lupa_password_wajib_valid(): void
    {
        $this->from('/login/lupa-password')
            ->post('/login/lupa-password', ['email' => 'bukan-email'])
            ->assertRedirect('/login/lupa-password')
            ->assertSessionHasErrors(['email' => 'Format email tidak valid.']);
    }

    public function test_email_tautan_reset_menuju_halaman_reset_panel_internal(): void
    {
        Notification::fake();
        $user = User::factory()->role(UserRole::Staf)->create();

        $this->post('/login/lupa-password', ['email' => $user->email]);

        Notification::assertSentTo($user, InternalResetPassword::class, function (InternalResetPassword $n) use ($user) {
            $mail = $n->toMail($user);

            return str_contains($mail->actionUrl, '/login/reset-password/')
                && str_contains($mail->actionUrl, urlencode($user->email))
                && $mail->actionText === 'Buat Password Baru';
        });
    }

    public function test_reset_password_dengan_token_valid_mengganti_password_dan_mengarah_ke_login(): void
    {
        $user = User::factory()->role(UserRole::Admin)->create();
        $token = Password::broker('users')->createToken($user);

        $this->get("/login/reset-password/{$token}?email=".urlencode($user->email))
            ->assertOk()
            ->assertSee('Buat password baru.')
            ->assertSee('Simpan Password');

        $this->post('/login/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'PasswordBaru123',
            'password_confirmation' => 'PasswordBaru123',
        ])->assertRedirect('/login')->assertSessionHas('status');

        $this->assertTrue(Hash::check('PasswordBaru123', $user->fresh()->password));

        // Token hanya sekali pakai.
        $this->post('/login/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'LainLagi12345',
            'password_confirmation' => 'LainLagi12345',
        ])->assertSessionHasErrors('email');

        // Dan login dengan password baru berhasil ke dashboard role-nya.
        $this->post('/login', ['email' => $user->email, 'password' => 'PasswordBaru123'])
            ->assertRedirect(route($user->role->dashboardRoute()));
    }

    public function test_reset_password_dengan_token_salah_ditolak(): void
    {
        $user = User::factory()->create();

        $this->from('/login/reset-password/salah')
            ->post('/login/reset-password', [
                'token' => 'salah',
                'email' => $user->email,
                'password' => 'PasswordBaru123',
                'password_confirmation' => 'PasswordBaru123',
            ])
            ->assertRedirect('/login/reset-password/salah')
            ->assertSessionHasErrors(['email' => 'Tautan reset tidak valid atau sudah kedaluwarsa. Minta tautan baru.']);

        $this->assertFalse(Hash::check('PasswordBaru123', $user->fresh()->password));
    }

    public function test_reset_password_memvalidasi_konfirmasi_dan_panjang(): void
    {
        $user = User::factory()->create();
        $token = Password::broker('users')->createToken($user);

        $this->post('/login/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors(['password' => 'Password minimal 8 karakter.']);

        $this->post('/login/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'PasswordBaru123', 'password_confirmation' => 'beda'])
            ->assertSessionHasErrors(['password' => 'Konfirmasi password tidak sama.']);
    }

    public function test_user_yang_sudah_login_tidak_bisa_membuka_halaman_lupa_password(): void
    {
        $this->actingAs(User::factory()->role(UserRole::Staf)->create())
            ->get('/login/lupa-password')
            ->assertRedirect('/staf/dashboard');
    }

    public function test_permintaan_lupa_password_dibatasi_dan_pesannya_tampil_di_form(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login/lupa-password', ['email' => 'a@example.com']);
        }

        $this->from('/login/lupa-password')
            ->followingRedirects()
            ->post('/login/lupa-password', ['email' => 'a@example.com'])
            ->assertOk()
            ->assertSee('Terlalu banyak percobaan. Coba lagi nanti.');
    }
}
