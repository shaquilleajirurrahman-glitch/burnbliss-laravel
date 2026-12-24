<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\DailyQuota;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kuota produksi harian PER VARIAN (satu baris = satu tanggal + satu varian), khusus Koordinator.
 */
class DailyQuotaManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $koordinator;

    private User $staf;

    private ProductVariant $original;

    private ProductVariant $oreo;

    protected function setUp(): void
    {
        parent::setUp();

        // Selasa, 20 Oktober 2026.
        $this->travelTo(CarbonImmutable::parse('2026-10-20 10:00:00'));

        $this->admin = User::factory()->role(UserRole::Admin)->create();
        $this->koordinator = User::factory()->role(UserRole::Koordinator)->create();
        $this->staf = User::factory()->role(UserRole::Staf)->create();

        $product = Product::create(['nama' => 'Basque Burnt Cheesecake', 'harga' => 23000]);
        $this->original = $product->variants()->create(['nama_varian' => 'Original', 'stok' => 99, 'harga_tambahan' => 0]);
        $this->oreo = $product->variants()->create(['nama_varian' => 'Oreo', 'stok' => 99, 'harga_tambahan' => 2000]);
    }

    private function kuota(string $tanggal, int $maks, int $terpakai = 0, ?ProductVariant $varian = null): DailyQuota
    {
        return DailyQuota::create([
            'tanggal' => $tanggal,
            'product_variant_id' => ($varian ?? $this->original)->id,
            'kuota_maksimal' => $maks,
            'kuota_terpakai' => $terpakai,
        ]);
    }

    // ── Hak akses ────────────────────────────────────────────

    public function test_hak_akses_kuota_per_role(): void
    {
        $quota = $this->kuota('2026-10-25', 30);

        $this->get('/internal/kuota')->assertRedirect('/login');

        // Staf & Admin: tidak ada akses sama sekali (kuota = data operasional milik Koordinator).
        foreach ([$this->staf, $this->admin] as $user) {
            $this->actingAs($user)->get('/internal/kuota')->assertForbidden();
            $this->actingAs($user)->post('/internal/kuota', ['tanggal' => '2026-10-26', 'product_variant_id' => $this->oreo->id, 'kuota_maksimal' => 10])->assertForbidden();
            $this->actingAs($user)->putJson("/internal/kuota/{$quota->id}", ['kuota_maksimal' => 5])->assertForbidden();
            $this->actingAs($user)->deleteJson("/internal/kuota/{$quota->id}")->assertForbidden();
        }
        $this->assertDatabaseHas('daily_quotas', ['id' => $quota->id, 'kuota_maksimal' => 30]);

        // Koordinator: lihat, atur, ubah, dan hapus.
        $this->actingAs($this->koordinator)->get('/internal/kuota')->assertOk()->assertSee('js-quota-delete', false);
        $this->actingAs($this->koordinator)->post('/internal/kuota', ['tanggal' => '2026-10-26', 'product_variant_id' => $this->oreo->id, 'kuota_maksimal' => 10])->assertRedirect();
        $this->actingAs($this->koordinator)->putJson("/internal/kuota/{$quota->id}", ['kuota_maksimal' => 40])->assertOk();
        $this->actingAs($this->koordinator)->deleteJson("/internal/kuota/{$quota->id}")->assertOk();

        $this->assertDatabaseMissing('daily_quotas', ['id' => $quota->id]);
        $this->assertDatabaseHas('daily_quotas', ['kuota_maksimal' => 10, 'product_variant_id' => $this->oreo->id]);
    }

    public function test_navbar_kelola_sesuai_role(): void
    {
        $this->actingAs($this->koordinator)->get('/internal/pesanan')->assertSee('/internal/produk')->assertSee('/internal/kuota');
        $this->actingAs($this->staf)->get('/internal/pesanan')->assertDontSee('/internal/produk')->assertDontSee('/internal/kuota');
        // Admin hanya melihat menu Pengguna.
        $this->actingAs($this->admin)->get('/internal/pengguna')
            ->assertSee('/internal/pengguna')->assertDontSee('/internal/produk')->assertDontSee('/internal/kuota');
    }

    // ── Read ─────────────────────────────────────────────────

    public function test_daftar_kuota_per_varian_menampilkan_sisa_dan_menyembunyikan_tanggal_lewat(): void
    {
        $this->kuota('2026-10-22', 40, 15, $this->original);
        $this->kuota('2026-10-22', 12, 12, $this->oreo);
        $this->kuota('2026-10-10', 30, 30); // sudah lewat

        $this->actingAs($this->koordinator)->get('/internal/kuota')
            ->assertOk()
            ->assertSee('Tanggal tanpa pengaturan khusus memakai kuota default dari form produk.')
            ->assertSeeInOrder(['Kamis, 22 Oktober 2026', 'Original', 'Sisa 25', 'Kamis, 22 Oktober 2026', 'Oreo', 'Penuh'])
            ->assertDontSee('10 Oktober 2026');

        $this->actingAs($this->koordinator)->get('/internal/kuota?tampil=semua')
            ->assertOk()
            ->assertSee('Sabtu, 10 Oktober 2026')
            ->assertSee('Sudah lewat');
    }

    public function test_form_kuota_menawarkan_semua_varian_dan_tiap_varian(): void
    {
        $this->actingAs($this->koordinator)->get('/internal/kuota')
            ->assertOk()
            ->assertSee('<option value="semua"', false)
            ->assertSee("<option value=\"{$this->original->id}\"", false)
            ->assertSee("<option value=\"{$this->oreo->id}\"", false);
    }

    // ── Create ───────────────────────────────────────────────

    public function test_atur_kuota_satu_varian(): void
    {
        $this->actingAs($this->koordinator)->post('/internal/kuota', [
            'tanggal' => '2026-10-25', 'product_variant_id' => $this->oreo->id, 'kuota_maksimal' => 50,
        ])
            ->assertRedirect('/internal/kuota')
            ->assertSessionHas('status', 'Kuota Oreo Minggu, 25 Oktober 2026 diatur: 50 pcs.');

        $quota = DailyQuota::sole();
        $this->assertSame($this->oreo->id, $quota->product_variant_id);
        $this->assertSame('2026-10-25', $quota->tanggal->toDateString());
        $this->assertSame(50, $quota->kuota_maksimal);
        $this->assertSame(0, $quota->kuota_terpakai);
    }

    public function test_atur_kuota_semua_varian_sekaligus(): void
    {
        $this->actingAs($this->koordinator)->post('/internal/kuota', [
            'tanggal' => '2026-10-25', 'product_variant_id' => 'semua', 'kuota_maksimal' => 20,
        ])->assertSessionHas('status', 'Kuota Minggu, 25 Oktober 2026 diatur 20 pcs untuk 2 varian.');

        $this->assertDatabaseCount('daily_quotas', 2);
        $this->assertSame([20, 20], DailyQuota::orderBy('product_variant_id')->pluck('kuota_maksimal')->all());
    }

    public function test_semua_varian_tidak_menimpa_kuota_varian_yang_sudah_diatur(): void
    {
        $this->kuota('2026-10-25', 30, 4, $this->original);

        $this->actingAs($this->koordinator)->post('/internal/kuota', [
            'tanggal' => '2026-10-25', 'product_variant_id' => 'semua', 'kuota_maksimal' => 50,
        ])->assertSessionHas('status', 'Kuota Minggu, 25 Oktober 2026 diatur 50 pcs untuk 1 varian.');

        $this->assertDatabaseCount('daily_quotas', 2);
        $asli = DailyQuota::where('product_variant_id', $this->original->id)->sole();
        $this->assertSame([30, 4], [$asli->kuota_maksimal, $asli->kuota_terpakai]); // tidak berubah
        $this->assertSame(50, DailyQuota::where('product_variant_id', $this->oreo->id)->sole()->kuota_maksimal);
    }

    public function test_varian_berbeda_boleh_punya_kuota_di_tanggal_yang_sama(): void
    {
        $this->kuota('2026-10-25', 30, 0, $this->original);

        $this->actingAs($this->koordinator)->post('/internal/kuota', [
            'tanggal' => '2026-10-25', 'product_variant_id' => $this->oreo->id, 'kuota_maksimal' => 10,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('daily_quotas', 2);
    }

    public function test_atur_kuota_memvalidasi_input(): void
    {
        $this->kuota('2026-10-25', 30);
        $atur = fn (array $data) => $this->actingAs($this->koordinator)->post('/internal/kuota', $data + [
            'tanggal' => '2026-10-26', 'product_variant_id' => $this->original->id, 'kuota_maksimal' => 10,
        ]);

        $atur(['tanggal' => '2026-10-19'])
            ->assertSessionHasErrors(['tanggal' => 'Kuota hanya bisa diatur untuk hari ini atau tanggal mendatang.']);
        $atur(['tanggal' => '2026-10-25'])
            ->assertSessionHasErrors(['product_variant_id' => 'Kuota varian ini untuk tanggal tersebut sudah diatur. Ubah nilainya di tabel.']);
        $atur(['kuota_maksimal' => 0])
            ->assertSessionHasErrors(['kuota_maksimal' => 'Kuota minimal 1 pcs.']);
        $atur(['product_variant_id' => 9999])
            ->assertSessionHasErrors(['product_variant_id' => 'Varian tidak valid.']);
        $atur(['product_variant_id' => ''])
            ->assertSessionHasErrors(['product_variant_id' => 'Pilih varian.']);

        $this->assertDatabaseCount('daily_quotas', 1);
    }

    public function test_semua_varian_ditolak_jika_semuanya_sudah_punya_kuota_di_tanggal_itu(): void
    {
        $this->kuota('2026-10-25', 30, 0, $this->original);
        $this->kuota('2026-10-25', 30, 0, $this->oreo);

        $this->actingAs($this->koordinator)->post('/internal/kuota', [
            'tanggal' => '2026-10-25', 'product_variant_id' => 'semua', 'kuota_maksimal' => 10,
        ])->assertSessionHasErrors(['product_variant_id' => 'Semua varian sudah punya kuota untuk tanggal ini. Ubah nilainya di tabel.']);
    }

    // ── Update (AJAX) ────────────────────────────────────────

    public function test_ubah_kuota_via_ajax(): void
    {
        $quota = $this->kuota('2026-10-22', 40, 15);

        $this->actingAs($this->koordinator)->putJson("/internal/kuota/{$quota->id}", ['kuota_maksimal' => 60])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Kuota Original Kamis, 22 Oktober 2026 diubah menjadi 60 pcs.')
            ->assertSee('Sisa 45')
            ->assertSee('Original');

        $this->assertSame(60, $quota->fresh()->kuota_maksimal);
    }

    public function test_kuota_tidak_bisa_diturunkan_di_bawah_yang_sudah_dipesan(): void
    {
        $quota = $this->kuota('2026-10-22', 40, 15);

        $this->actingAs($this->koordinator)->putJson("/internal/kuota/{$quota->id}", ['kuota_maksimal' => 10])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kuota_maksimal' => 'Kuota tidak boleh kurang dari 15 pcs (jumlah yang sudah dipesan untuk varian dan tanggal ini).']);

        $this->actingAs($this->koordinator)->putJson("/internal/kuota/{$quota->id}", ['kuota_maksimal' => 15])->assertOk();
        $this->assertSame(15, $quota->fresh()->kuota_maksimal);
    }

    // ── Delete ───────────────────────────────────────────────

    public function test_hapus_kuota_hanya_jika_belum_ada_pesanan(): void
    {
        $kosong = $this->kuota('2026-10-24', 30, 0, $this->oreo);
        $terisi = $this->kuota('2026-10-22', 40, 3);

        $this->actingAs($this->koordinator)->deleteJson("/internal/kuota/{$kosong->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Kuota Oreo Sabtu, 24 Oktober 2026 dihapus. Kembali memakai kuota harian varian (30 pcs).');
        $this->assertDatabaseMissing('daily_quotas', ['id' => $kosong->id]);

        $this->actingAs($this->koordinator)->deleteJson("/internal/kuota/{$terisi->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['kuota' => 'Kuota tidak bisa dihapus karena sudah ada 3 pcs Original dipesan untuk tanggal ini. Ubah nilainya saja.']);
        $this->assertDatabaseHas('daily_quotas', ['id' => $terisi->id]);
    }

    // ── Integrasi dengan checkout ────────────────────────────

    public function test_kuota_yang_diatur_koordinator_membatasi_checkout_hanya_untuk_varian_itu(): void
    {
        $this->actingAs($this->koordinator)->post('/internal/kuota', [
            'tanggal' => '2026-10-22', 'product_variant_id' => $this->original->id, 'kuota_maksimal' => 2,
        ]);
        auth()->logout();

        $formulir = fn () => $this->from('/checkout')->post('/checkout', [
            'nama_pelanggan' => 'Sinta', 'nomor_hp' => '081234567890', 'metode_pengiriman' => 'ambil_sendiri',
            'metode_pembayaran' => 'cash', 'tanggal_ambil' => '2026-10-22',
        ]);

        // 3 Original > kuota Original (2): ditolak.
        $this->postJson('/cart/add', ['variant_id' => $this->original->id, 'jumlah' => 3])->assertOk();
        $formulir()->assertSessionHasErrors('tanggal_ambil');
        $this->assertStringContainsString('Kuota Original', session('errors')->first('tanggal_ambil'));
        $this->assertStringContainsString('tinggal 2 pcs', session('errors')->first('tanggal_ambil'));
        $this->assertDatabaseCount('orders', 0);

        // Oreo tidak dibatasi kuota Original (memakai default 30): lolos.
        $this->postJson('/cart/remove', ['variant_id' => $this->original->id])->assertOk();
        $this->postJson('/cart/add', ['variant_id' => $this->oreo->id, 'jumlah' => 3])->assertOk();
        $formulir()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('orders', 1);
    }
}
