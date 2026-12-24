<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\User;
use App\Rules\TanpaInjeksi;
use App\Support\Pencarian;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Lapisan tambahan anti SQL injection: filter regex di form dan pembersihan kotak pencarian.
 * (Perlindungan utamanya tetap query berparameter; tes ini memastikan input berbahaya ditolak/dibuang
 * dan teks wajar tidak ikut terblokir.)
 */
class InputSecurityTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function teksBerbahaya(): array
    {
        return [
            'tautologi kutip' => ["x' OR '1'='1"],
            'or angka' => ['1 OR 1=1'],
            'union select' => ['abc UNION SELECT password FROM users'],
            'union all select' => ['abc union  all  select 1,2'],
            'drop table' => ['1; DROP TABLE users'],
            'komentar akhir' => ["admin'--"],
            'komentar blok' => ['a/**/b'],
            'sleep' => ['x AND SLEEP(5)'],
            'information_schema' => ['SELECT * FROM information_schema.tables'],
            'tag script' => ['<script>alert(1)</script>'],
            'backtick' => ['`whoami`'],
            'backslash' => ['a\\b'],
            'karakter kontrol' => ["foo\x00bar"],
        ];
    }

    /** @return array<string, array{string}> */
    public static function teksWajar(): array
    {
        return [
            'kalimat biasa' => ['Pilih satu dari beberapa varian favorit kamu.'],
            'apostrof' => ["Rock 'n' roll dan Mama's bakery"],
            'harga dan tanda baca' => ['Basque Burnt Cheesecake – Rp 50.000, enak banget!'],
            'alamat' => ['Jl. Merdeka No. 5, RT 01/RW 02, Jakarta Timur (dekat masjid)'],
            'kata select biasa' => ['Select your favorite from the menu'],
            'tanda pagar' => ['Nomor #5 dan atau lainnya'],
            'huruf aksen' => ['Crème brûlée spesial'],
        ];
    }

    private function lolos(string $nilai): bool
    {
        return Validator::make(['t' => $nilai], ['t' => [new TanpaInjeksi]])->passes();
    }

    #[DataProvider('teksBerbahaya')]
    public function test_teks_berbahaya_ditolak(string $nilai): void
    {
        $this->assertFalse($this->lolos($nilai), "Seharusnya ditolak: {$nilai}");
    }

    #[DataProvider('teksWajar')]
    public function test_teks_wajar_tetap_lolos(string $nilai): void
    {
        $this->assertTrue($this->lolos($nilai), "Seharusnya lolos: {$nilai}");
    }

    public function test_kata_kunci_pencarian_dibersihkan(): void
    {
        $this->assertSame('rina', Pencarian::bersihkan('  rina  '));
        $this->assertSame("O'Brien", Pencarian::bersihkan("O'Brien"));
        $this->assertSame('rina@email.com', Pencarian::bersihkan('rina@email.com'));
        $this->assertSame("' OR 11 --", Pencarian::bersihkan("' OR 1=1 --")); // = dibuang
        $this->assertSame('x DROP TABLE users --', Pencarian::bersihkan('x"; DROP TABLE users; --'));
        $this->assertSame('_', Pencarian::bersihkan('%_%;=<>"`\\')); // garis bawah tetap (dipakai di email); di LIKE di-escape
        $this->assertSame(50, mb_strlen(Pencarian::bersihkan(str_repeat('a', 200))));
    }

    public function test_form_lacak_menolak_kode_dan_nomor_hp_berformat_aneh(): void
    {
        $this->postJson('/lacak/cari', ['kode' => "BNB' OR 1=1", 'nomor_hp' => '081234567890'])
            ->assertUnprocessable()->assertJsonValidationErrors('kode');

        $this->postJson('/lacak/cari', ['kode' => 'BNB-2026-ABC123', 'nomor_hp' => "0812'; DROP TABLE orders;--"])
            ->assertUnprocessable()->assertJsonValidationErrors('nomor_hp');
    }

    public function test_pendaftaran_pelanggan_menolak_nama_dan_email_berbahaya(): void
    {
        $dasar = ['name' => 'Budi Santoso', 'email' => 'budi@email.com', 'password' => 'Rahasia123', 'setuju' => '1'];

        // Pendaftaran dibatasi per kombinasi email + IP, jadi tiap percobaan memakai email berbeda.
        foreach (["Budi'); DROP TABLE customers;--", '<b>Budi</b>', 'Budi123', '@@@'] as $i => $nama) {
            $this->post('/daftar', [...$dasar, 'email' => "n{$i}@email.com", 'name' => $nama])->assertSessionHasErrors('name');
        }
        foreach (["budi'@email.com", 'bu di@email.com', 'budi@email', 'budi@email.com;x'] as $i => $email) {
            $this->post('/daftar', [...$dasar, 'email' => $email.$i])->assertSessionHasErrors('email');
        }
        $this->assertDatabaseCount('customers', 0);

        // Nama wajar (aksen, apostrof, tanda hubung, titik) tetap diterima.
        $this->post('/daftar', [...$dasar, 'email' => 'koma@email.com', 'name' => "Siti Nur-Aini D'Angelo, S.Kom"])->assertSessionHasErrors('name'); // koma tidak termasuk daftar putih nama orang
        $this->post('/daftar', [...$dasar, 'name' => "Siti Nur-Aini D'Angelo S.Kom."])->assertSessionDoesntHaveErrors('name');
        $this->assertSame(1, Customer::count());
    }

    public function test_kode_kupon_keranjang_hanya_huruf_dan_angka(): void
    {
        $this->post('/cart/kupon', ['kode' => "HEMAT' OR '1'='1"])->assertSessionHasErrors('kode');
        $this->post('/cart/kupon', ['kode' => 'HEMAT-10'])->assertSessionHasErrors('kode');
    }

    public function test_login_menolak_email_berformat_aneh_tanpa_error_server(): void
    {
        $this->post('/login', ['email' => "admin'--@x.com", 'password' => 'apa-saja'])->assertSessionHasErrors('email');
        $this->post('/masuk', ['email' => "' OR 1=1 --", 'password' => 'apa-saja'])->assertSessionHasErrors('email');
    }

    public function test_admin_form_pengguna_menolak_nama_dan_email_berbahaya(): void
    {
        $admin = User::factory()->role(UserRole::Admin)->create();

        $this->actingAs($admin)->post('/internal/pengguna', [
            'name' => 'Rina<script>', 'email' => "rina'@burnbliss.com", 'role' => 'staf',
            'password' => 'rahasia-123', 'password_confirmation' => 'rahasia-123',
        ])->assertSessionHasErrors(['name', 'email']);

        $this->assertDatabaseCount('users', 1);

        // Nama akun seperti pada seeder (memakai &) tetap diterima.
        $this->actingAs($admin)->post('/internal/pengguna', [
            'name' => 'Admin Burn & Bliss 2', 'email' => 'admin2@burnbliss.com', 'role' => 'staf',
            'password' => 'rahasia-123', 'password_confirmation' => 'rahasia-123',
        ])->assertSessionDoesntHaveErrors();
    }

    public function test_pencarian_menu_dan_parameter_url_aneh_tidak_menimbulkan_error(): void
    {
        $this->seed(ProductSeeder::class);

        foreach (["' OR 1=1 --", '"; DROP TABLE products; --', '%', '_', '\\', 'UNION SELECT 1'] as $q) {
            $this->get('/menu?q='.urlencode($q))->assertOk();
        }
        $this->get('/menu?kategori='.urlencode("x' OR '1'='1"))->assertOk();
        $this->assertDatabaseHas('products', ['id' => 1]);

        // Parameter di path yang tidak sesuai pola langsung 404.
        $this->get('/info/'.urlencode("x' OR 1=1"))->assertNotFound();
        $this->get('/lacak?kode='.urlencode("BNB' OR 1=1--"))->assertOk();
    }
}
