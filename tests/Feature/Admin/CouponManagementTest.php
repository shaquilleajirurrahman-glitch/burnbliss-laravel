<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\User;
use App\Services\CouponService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CouponManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $koordinator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-10-20 10:00:00'));
        $this->koordinator = User::factory()->role(UserRole::Koordinator)->create();
    }

    /**
     * @param  array<string, mixed>  $override
     * @return array<string, mixed>
     */
    private function data(array $override = []): array
    {
        return array_merge([
            'kode' => 'manis10', 'jenis' => 'persen', 'nilai' => 10, 'min_belanja' => 50000,
            'berlaku_sampai' => '2026-12-31', 'batas_pemakaian' => 100, 'aktif' => '1',
        ], $override);
    }

    private function kupon(array $override = []): Coupon
    {
        return Coupon::create(array_merge([
            'kode' => 'HEMAT15K', 'jenis' => 'nominal', 'nilai' => 15000, 'min_belanja' => 100000,
            'berlaku_sampai' => '2026-12-31', 'batas_pemakaian' => 0, 'aktif' => true,
        ], $override));
    }

    public function test_hanya_koordinator_yang_bisa_mengelola_kupon(): void
    {
        $kupon = $this->kupon();
        $this->get('/internal/kupon')->assertRedirect('/login');

        foreach ([UserRole::Admin, UserRole::Staf] as $role) {
            $this->actingAs(User::factory()->role($role)->create());
            $this->get('/internal/kupon')->assertForbidden();
            $this->get('/internal/kupon/create')->assertForbidden();
            $this->post('/internal/kupon', $this->data())->assertForbidden();
            $this->get("/internal/kupon/{$kupon->id}/edit")->assertForbidden();
            $this->put("/internal/kupon/{$kupon->id}", $this->data())->assertForbidden();
            $this->delete("/internal/kupon/{$kupon->id}")->assertForbidden();
        }

        $this->assertDatabaseCount('coupons', 1);
        $this->actingAs($this->koordinator)->get('/internal/kupon')->assertOk();
    }

    public function test_menu_kupon_hanya_tampil_untuk_koordinator(): void
    {
        $this->actingAs($this->koordinator)->get('/internal/pesanan')->assertSee('/internal/kupon', false);
        $this->actingAs(User::factory()->role(UserRole::Staf)->create())->get('/internal/pesanan')->assertDontSee('/internal/kupon', false);
    }

    public function test_daftar_kupon_menampilkan_status_dan_pemakaian(): void
    {
        $this->kupon();
        $this->kupon(['kode' => 'RAME20', 'jenis' => 'persen', 'nilai' => 20, 'berlaku_sampai' => '2026-10-15']);
        $this->kupon(['kode' => 'NEWBIE5', 'jenis' => 'persen', 'nilai' => 5, 'aktif' => false, 'batas_pemakaian' => 200]);

        $this->actingAs($this->koordinator)->get('/internal/kupon')->assertOk()
            ->assertSeeInOrder(['HEMAT15K', 'Potongan Rp 15.000', 'Rp 100.000', 'Aktif'])
            ->assertSeeInOrder(['RAME20', 'Diskon 20%', 'Kedaluwarsa'])
            ->assertSeeInOrder(['NEWBIE5', '0 / 200', 'Nonaktif'])
            ->assertSee('0 / tanpa batas');
    }

    public function test_tambah_kupon_menyimpan_kode_huruf_besar(): void
    {
        $this->actingAs($this->koordinator)->get('/internal/kupon/create')->assertOk()->assertSee('Simpan Kupon');

        $this->post('/internal/kupon', $this->data())->assertRedirect('/internal/kupon');

        $kupon = Coupon::sole();
        $this->assertSame('MANIS10', $kupon->kode);
        $this->assertSame([10, 50000, 100, true], [$kupon->nilai, $kupon->min_belanja, $kupon->batas_pemakaian, $kupon->aktif]);
        $this->assertSame('2026-12-31', $kupon->berlaku_sampai->toDateString());
    }

    public function test_validasi_kupon(): void
    {
        $this->actingAs($this->koordinator);

        $this->post('/internal/kupon', $this->data(['kode' => '', 'nilai' => '', 'berlaku_sampai' => '']))
            ->assertSessionHasErrors(['kode', 'nilai', 'berlaku_sampai']);
        $this->post('/internal/kupon', $this->data(['kode' => 'ada spasi!']))->assertSessionHasErrors('kode');
        $this->post('/internal/kupon', $this->data(['nilai' => 101]))->assertSessionHasErrors(['nilai' => 'Nilai diskon persen maksimal 100.']);
        $this->post('/internal/kupon', $this->data(['jenis' => 'nominal', 'nilai' => 101]))->assertSessionHasNoErrors();
        $this->post('/internal/kupon', $this->data(['kode' => 'LAMPAU', 'berlaku_sampai' => '2026-10-19']))->assertSessionHasErrors('berlaku_sampai');
        $this->post('/internal/kupon', $this->data(['kode' => 'NOL', 'min_belanja' => -1]))->assertSessionHasErrors('min_belanja');
        $this->post('/internal/kupon', $this->data(['kode' => 'JENIS', 'jenis' => 'gratis']))->assertSessionHasErrors('jenis');
    }

    public function test_kode_harus_unik_termasuk_kupon_yang_sudah_dihapus(): void
    {
        $this->kupon(['kode' => 'MANIS10'])->delete();

        $this->actingAs($this->koordinator)->post('/internal/kupon', $this->data())->assertSessionHasErrors(['kode' => 'Kode kupon sudah dipakai.']);
    }

    public function test_ubah_kupon_boleh_menyimpan_kode_sendiri_dan_tanggal_lampau(): void
    {
        $kupon = $this->kupon(['berlaku_sampai' => '2026-10-01']);

        $this->actingAs($this->koordinator)->get("/internal/kupon/{$kupon->id}/edit")->assertOk()->assertSee('HEMAT15K');

        $this->put("/internal/kupon/{$kupon->id}", $this->data(['kode' => 'HEMAT15K', 'jenis' => 'nominal', 'nilai' => 20000, 'berlaku_sampai' => '2026-10-01', 'aktif' => '0']))
            ->assertRedirect('/internal/kupon');

        $kupon->refresh();
        $this->assertSame([20000, false], [$kupon->nilai, $kupon->aktif]);
    }

    public function test_hapus_kupon_adalah_soft_delete(): void
    {
        $kupon = $this->kupon();

        $this->actingAs($this->koordinator)->delete("/internal/kupon/{$kupon->id}")->assertRedirect('/internal/kupon');

        $this->assertSoftDeleted($kupon);
        $this->get('/internal/kupon')->assertSee('Belum ada kupon');
        $this->assertNull(app(CouponService::class)->cari('HEMAT15K'));
    }
}
