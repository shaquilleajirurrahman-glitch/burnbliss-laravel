<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ShippingMethod;
use App\Enums\UserRole;
use App\Models\DailyQuota;
use App\Models\Order;
use App\Models\Package;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\OrderAccess;
use App\Services\OrderTimeline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $koordinator;

    private User $staf;

    private ProductVariant $variant;

    private int $urutan = 0;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->admin = User::factory()->role(UserRole::Admin)->create(['name' => 'Admin Uji']);
        $this->koordinator = User::factory()->role(UserRole::Koordinator)->create(['name' => 'Koordinator Uji']);
        $this->staf = User::factory()->role(UserRole::Staf)->create(['name' => 'Staf Uji']);

        $product = Product::create(['nama' => 'Basque Burnt Cheesecake', 'harga' => 23000]);
        $this->variant = $product->variants()->create(['nama_varian' => 'Original', 'stok' => 50, 'harga_tambahan' => 0]);
    }

    /**
     * Buat pesanan langsung dengan status tertentu (tanpa lewat checkout).
     *
     * @param  array<string, mixed>  $attrs
     */
    private function pesanan(
        OrderStatus $status,
        PaymentMethod $metode = PaymentMethod::Transfer,
        ?PaymentStatus $bayar = null,
        array $attrs = [],
    ): Order {
        $this->urutan++;

        $order = Order::create(array_merge([
            'kode_pesanan' => sprintf('BNB-2026-T%05d', $this->urutan),
            'nama_pelanggan' => "Pelanggan {$this->urutan}",
            'nomor_hp' => sprintf('0812%08d', $this->urutan),
            'total_harga' => 46000,
            'status' => $status,
            'metode_pengiriman' => ShippingMethod::AmbilSendiri,
            'metode_pembayaran' => $metode,
            'tanggal_ambil' => '2026-10-22',
        ], $attrs));

        $order->items()->create([
            'product_variant_id' => $this->variant->id,
            'jumlah' => 2,
            'harga_satuan' => 23000,
            'subtotal' => 46000,
        ]);

        if ($bayar) {
            $path = null;
            if ($metode->butuhBukti()) {
                $path = "bukti/{$order->kode_pesanan}.jpg";
                Storage::disk('local')->put($path, UploadedFile::fake()->image('bukti.jpg', 400, 600)->getContent());
            }

            $order->payments()->create(['metode' => $metode, 'jumlah' => 46000, 'status' => $bayar, 'bukti_transfer' => $path]);
        }

        return $order;
    }

    private function menungguVerifikasi(): Order
    {
        return $this->pesanan(OrderStatus::MenungguVerifikasi, PaymentMethod::Transfer, PaymentStatus::MenungguVerifikasi);
    }

    private function url(Order $order, string $aksi = ''): string
    {
        return "/internal/pesanan/{$order->kode_pesanan}".($aksi ? "/{$aksi}" : '');
    }

    // ── Akses halaman ────────────────────────────────────────

    public function test_tamu_diarahkan_ke_login(): void
    {
        $order = $this->menungguVerifikasi();

        $this->get('/internal/pesanan')->assertRedirect('/login');
        $this->post($this->url($order, 'verifikasi'), ['keputusan' => 'terima'])->assertRedirect('/login');
        $this->get('/internal/pembayaran/'.$order->payments()->value('id').'/bukti')->assertRedirect('/login');
    }

    public function test_koordinator_dan_staf_bisa_membuka_halaman_pesanan_admin_ditolak(): void
    {
        $this->actingAs($this->admin)->get('/internal/pesanan')->assertForbidden();
        $this->actingAs($this->admin)->getJson('/internal/pesanan')->assertForbidden();
        $this->actingAs($this->koordinator)->get('/internal/pesanan')->assertOk()->assertSee('Kelola Pesanan');
        $this->actingAs($this->koordinator)->get('/internal/pesanan')->assertOk()->assertSee('Kelola Pesanan');
        $this->actingAs($this->staf)->get('/internal/pesanan')->assertOk()->assertSee('Antrean Produksi');
    }

    public function test_koordinator_memfilter_pesanan_menurut_rentang_tanggal_ambil(): void
    {
        $a = $this->pesanan(OrderStatus::Diproses, attrs: ['tanggal_ambil' => '2026-10-20']);
        $b = $this->pesanan(OrderStatus::Diproses, attrs: ['tanggal_ambil' => '2026-10-22']);
        $c = $this->pesanan(OrderStatus::Diproses, attrs: ['tanggal_ambil' => '2026-10-24']);

        $kode = fn (array $query) => collect([$a, $b, $c])
            ->filter(fn (Order $o) => str_contains(
                $this->actingAs($this->koordinator)->getJson('/internal/pesanan?'.http_build_query($query))->json('html'),
                $o->kode_pesanan,
            ))->map->kode_pesanan->values()->all();

        $this->assertSame([$a->kode_pesanan, $b->kode_pesanan, $c->kode_pesanan], $kode([]));
        $this->assertSame([$b->kode_pesanan, $c->kode_pesanan], $kode(['dari' => '2026-10-21']));
        $this->assertSame([$a->kode_pesanan, $b->kode_pesanan], $kode(['sampai' => '2026-10-22']));
        $this->assertSame([$b->kode_pesanan], $kode(['dari' => '2026-10-22', 'sampai' => '2026-10-22']));
        // Rentang terbalik ditukar; nilai tak valid diabaikan.
        $this->assertSame([$b->kode_pesanan], $kode(['dari' => '2026-10-23', 'sampai' => '2026-10-21']));
        $this->assertSame([$a->kode_pesanan, $b->kode_pesanan, $c->kode_pesanan], $kode(['dari' => 'bukan-tanggal', 'sampai' => '2026-13-45']));
    }

    public function test_antrean_staf_punya_chip_tanggal_dan_default_tanggal_terdekat(): void
    {
        $dekat = $this->pesanan(OrderStatus::Diproses, attrs: ['tanggal_ambil' => '2026-10-22']);
        $dekat2 = $this->pesanan(OrderStatus::Dikonfirmasi, attrs: ['tanggal_ambil' => '2026-10-22']);
        $jauh = $this->pesanan(OrderStatus::Siap, attrs: ['tanggal_ambil' => '2026-10-23']);
        $this->pesanan(OrderStatus::Selesai, attrs: ['tanggal_ambil' => '2026-10-25']); // bukan antrean: tidak ada chip-nya

        $page = $this->actingAs($this->staf)->get('/internal/pesanan')->assertOk();
        $page->assertSeeInOrder(['Kamis, 22 Okt', 'Jumat, 23 Okt', 'Semua tanggal'])
            ->assertDontSee('Minggu, 25 Okt')
            ->assertSee($dekat->kode_pesanan)->assertSee($dekat2->kode_pesanan)
            ->assertDontSee($jauh->kode_pesanan);

        $json = $this->actingAs($this->staf)->getJson('/internal/pesanan?tanggal=2026-10-23');
        $this->assertStringContainsString($jauh->kode_pesanan, $json->json('html'));
        $this->assertStringNotContainsString($dekat->kode_pesanan, $json->json('html'));
        $this->assertSame(['2026-10-22' => 2, '2026-10-23' => 1, 'semua' => 3], $json->json('tanggal_counts'));

        $semua = $this->actingAs($this->staf)->getJson('/internal/pesanan?tanggal=semua')->json('html');
        foreach ([$dekat, $dekat2, $jauh] as $order) {
            $this->assertStringContainsString($order->kode_pesanan, $semua);
        }
    }

    public function test_pencarian_antrean_staf_mencakup_semua_tanggal_kecuali_chip_dipilih(): void
    {
        $dekat = $this->pesanan(OrderStatus::Diproses, attrs: ['tanggal_ambil' => '2026-10-22', 'nama_pelanggan' => 'Budi Dekat']);
        $jauh = $this->pesanan(OrderStatus::Siap, attrs: ['tanggal_ambil' => '2026-10-23', 'nama_pelanggan' => 'Citra Jauh']);

        // Tanpa memilih chip, mencari menemukan pesanan di tanggal mana pun (bukan hanya tanggal terdekat).
        $cari = $this->actingAs($this->staf)->get('/internal/pesanan?q=Citra')->assertOk();
        $cari->assertSee($jauh->kode_pesanan)->assertDontSee($dekat->kode_pesanan);

        // Chip yang dipilih tetap dihormati bersama pencarian.
        $dipilih = $this->actingAs($this->staf)->getJson('/internal/pesanan?q=Citra&tanggal=2026-10-22')->json('html');
        $this->assertStringNotContainsString($jauh->kode_pesanan, $dipilih);
    }

    public function test_modal_detail_menyertakan_aksi_produksi_dan_tandai_lunas_sesuai_status(): void
    {
        $diproses = $this->pesanan(OrderStatus::Diproses, PaymentMethod::Transfer, PaymentStatus::Diterima);
        $siapTunai = $this->pesanan(OrderStatus::Siap, PaymentMethod::Cash, PaymentStatus::MenungguPembayaran);
        $selesai = $this->pesanan(OrderStatus::Selesai, PaymentMethod::Qris, PaymentStatus::Diterima);
        $tunaiBaru = $this->pesanan(OrderStatus::MenungguPembayaran, PaymentMethod::Cash, PaymentStatus::MenungguPembayaran);

        $aksi = fn (Order $o) => $this->actingAs($this->koordinator)->getJson($this->url($o))->assertOk();

        $res = $aksi($diproses);
        $this->assertSame(['Tandai Siap Diambil'], array_column($res->json('aksi'), 'label'));
        $this->assertSame('siap', $res->json('aksi.0.payload.status'));
        $this->assertSame('Transfer Bank · bukti terverifikasi', $res->json('pembayaran_ket'));

        $res = $aksi($siapTunai);
        $this->assertSame(['Selesaikan Pesanan', 'Tandai Lunas'], array_column($res->json('aksi'), 'label'));
        $this->assertSame('Tunai · bayar saat ambil di toko', $res->json('pembayaran_ket'));
        $this->assertFalse($res->json('butuh_bukti'));

        $this->assertSame([], $aksi($selesai)->json('aksi'));
        $this->assertSame('Siap diambil / dikirim', $aksi($siapTunai)->json('status_label'));
        $this->assertSame('Menunggu bayar tunai', $aksi($tunaiBaru)->json('status_label'));
        // Tunai baru bisa dilunasi saat Siap/Selesai; sebelum itu satu-satunya aksi adalah membatalkan.
        $this->assertSame(['Batalkan Pesanan'], array_column($aksi($tunaiBaru)->json('aksi'), 'label'));
    }

    // ── Pembatalan (manual & otomatis) ───────────────────────

    /** Ubah updated_at tanpa lewat Eloquent (yang otomatis menimpanya). */
    private function umurkan(Order $order, int $jam): void
    {
        DB::table('orders')->where('id', $order->id)->update(['updated_at' => now()->subHours($jam)]);
    }

    private function kuota(int $terpakai, string $tanggal = '2026-10-22'): DailyQuota
    {
        return DailyQuota::create(['tanggal' => $tanggal, 'product_variant_id' => $this->variant->id, 'kuota_maksimal' => 30, 'kuota_terpakai' => $terpakai]);
    }

    public function test_koordinator_membatalkan_pesanan_belum_dibayar_dan_stok_serta_kuota_kembali(): void
    {
        $order = $this->pesanan(OrderStatus::MenungguPembayaran); // 2 pcs
        $kuota = $this->kuota(5);
        $stokAwal = $this->variant->fresh()->stok;

        $res = $this->actingAs($this->koordinator)->postJson($this->url($order, 'batalkan'))
            ->assertOk()
            ->assertJsonPath('order.status', 'dibatalkan');

        $this->assertStringContainsString('Dibatalkan', $res->json('row'));
        $this->assertSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        $this->assertSame($stokAwal + 2, $this->variant->fresh()->stok);
        $this->assertSame(3, $kuota->fresh()->kuota_terpakai);

        $log = $order->statusLogs()->latest('id')->first();
        $this->assertSame(OrderStatus::Dibatalkan, $log->status_baru);
        $this->assertSame($this->koordinator->id, $log->created_by);

        // Tidak bisa dibatalkan dua kali (stok/kuota tidak dikembalikan lagi).
        $this->actingAs($this->koordinator)->postJson($this->url($order, 'batalkan'))->assertUnprocessable();
        $this->assertSame($stokAwal + 2, $this->variant->fresh()->stok);
    }

    public function test_pembatalan_hanya_untuk_pesanan_menunggu_pembayaran_dan_hanya_koordinator(): void
    {
        $dikonfirmasi = $this->pesanan(OrderStatus::Dikonfirmasi, PaymentMethod::Qris, PaymentStatus::Diterima);
        $verifikasi = $this->menungguVerifikasi();
        $belumBayar = $this->pesanan(OrderStatus::MenungguPembayaran);

        foreach ([$dikonfirmasi, $verifikasi] as $order) {
            $this->actingAs($this->koordinator)->postJson($this->url($order, 'batalkan'))
                ->assertUnprocessable()
                ->assertJsonValidationErrors('status');
            $this->assertNotSame(OrderStatus::Dibatalkan, $order->fresh()->status);
        }

        $this->actingAs($this->staf)->postJson($this->url($belumBayar, 'batalkan'))->assertForbidden();
        $this->actingAs($this->admin)->postJson($this->url($belumBayar, 'batalkan'))->assertForbidden();
        $this->assertSame(OrderStatus::MenungguPembayaran, $belumBayar->fresh()->status);
    }

    public function test_modal_detail_menawarkan_batalkan_dan_teks_batas_waktu(): void
    {
        $belumBayar = $this->pesanan(OrderStatus::MenungguPembayaran);

        $json = $this->actingAs($this->koordinator)->getJson($this->url($belumBayar))->assertOk();

        $this->assertSame(['Batalkan Pesanan'], array_column($json->json('aksi'), 'label'));
        $this->assertTrue($json->json('aksi.0.bahaya'));
        $this->assertSame('Belum ada bukti · batal otomatis jika lewat 24 jam', $json->json('teks_tanpa_bukti'));
        $this->assertSame('Transfer Bank · belum unggah bukti', $json->json('pembayaran_ket'));
    }

    public function test_perintah_batalkan_kedaluwarsa_hanya_membatalkan_transfer_qris_tanpa_bukti_lewat_24_jam(): void
    {
        $kuota = $this->kuota(8);
        $stokAwal = $this->variant->fresh()->stok;

        $transferLama = $this->pesanan(OrderStatus::MenungguPembayaran, PaymentMethod::Transfer);
        $qrisLama = $this->pesanan(OrderStatus::MenungguPembayaran, PaymentMethod::Qris);
        $transferBaru = $this->pesanan(OrderStatus::MenungguPembayaran, PaymentMethod::Transfer);
        $tunaiLama = $this->pesanan(OrderStatus::MenungguPembayaran, PaymentMethod::Cash, PaymentStatus::MenungguPembayaran);
        $verifikasiLama = $this->menungguVerifikasi();
        $siapLama = $this->pesanan(OrderStatus::Diproses, PaymentMethod::Transfer, PaymentStatus::Diterima);

        // Pesanan asli selalu punya log "dibuat"; log pembatalan harus tetap yang terbaca terakhir.
        $transferLama->statusLogs()->create(['status_baru' => OrderStatus::MenungguPembayaran, 'keterangan' => 'Pesanan dibuat oleh pelanggan.']);

        $this->umurkan($transferLama, 25);
        $this->umurkan($qrisLama, 48);
        $this->umurkan($transferBaru, 23);
        $this->umurkan($tunaiLama, 72);
        $this->umurkan($verifikasiLama, 72);
        $this->umurkan($siapLama, 72);

        $this->artisan('pesanan:batalkan-kedaluwarsa')->expectsOutput('2 pesanan kedaluwarsa dibatalkan.')->assertSuccessful();

        $this->assertSame(OrderStatus::Dibatalkan, $transferLama->fresh()->status);
        $this->assertSame(OrderStatus::Dibatalkan, $qrisLama->fresh()->status);
        $this->assertSame(OrderStatus::MenungguPembayaran, $transferBaru->fresh()->status);
        $this->assertSame(OrderStatus::MenungguPembayaran, $tunaiLama->fresh()->status);
        $this->assertSame(OrderStatus::MenungguVerifikasi, $verifikasiLama->fresh()->status);
        $this->assertSame(OrderStatus::Diproses, $siapLama->fresh()->status);

        // 2 pesanan x 2 pcs dikembalikan ke stok dan kuota.
        $this->assertSame($stokAwal + 4, $this->variant->fresh()->stok);
        $this->assertSame(4, $kuota->fresh()->kuota_terpakai);

        $log = $transferLama->statusLogs()->reorder()->latest('id')->first();
        $this->assertNull($log->created_by);
        $this->assertStringContainsString('otomatis', $log->keterangan);

        // Tampil di modal detail sesuai desain; dijalankan lagi tidak membatalkan apa pun.
        $this->actingAs($this->koordinator)->getJson($this->url($transferLama))
            ->assertJsonPath('pembayaran_ket', 'Transfer Bank · batal otomatis (24 jam)');
        $this->artisan('pesanan:batalkan-kedaluwarsa')->expectsOutput('0 pesanan kedaluwarsa dibatalkan.');

        // Opsi --jam mengubah batas.
        $this->artisan('pesanan:batalkan-kedaluwarsa', ['--jam' => 22])->expectsOutput('1 pesanan kedaluwarsa dibatalkan.');
        $this->assertSame(OrderStatus::Dibatalkan, $transferBaru->fresh()->status);
    }

    public function test_bukti_ditolak_memulai_ulang_hitungan_24_jam(): void
    {
        $order = $this->menungguVerifikasi();
        $this->umurkan($order, 72); // dibuat 3 hari lalu, baru sekarang bukti ditolak

        $this->actingAs($this->koordinator)
            ->postJson($this->url($order, 'verifikasi'), ['keputusan' => 'tolak', 'catatan' => 'Nominal kurang'])
            ->assertOk();

        $this->artisan('pesanan:batalkan-kedaluwarsa')->expectsOutput('0 pesanan kedaluwarsa dibatalkan.');
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->fresh()->status);
    }

    public function test_pembatalan_otomatis_berjalan_sendiri_saat_ada_request_tanpa_cron(): void
    {
        config(['burnbliss.batal_otomatis_saat_request' => true]);

        $kuota = $this->kuota(4);
        $lama = $this->pesanan(OrderStatus::MenungguPembayaran, PaymentMethod::Qris);
        $baru = $this->pesanan(OrderStatus::MenungguPembayaran, PaymentMethod::Transfer);
        $this->umurkan($lama, 30);

        // Request web biasa (halaman publik) sudah cukup memicu pengecekan.
        $this->get('/')->assertOk();

        $this->assertSame(OrderStatus::Dibatalkan, $lama->fresh()->status);
        $this->assertSame(OrderStatus::MenungguPembayaran, $baru->fresh()->status);
        $this->assertSame(2, $kuota->fresh()->kuota_terpakai);
        $this->assertTrue($lama->statusLogs()->reorder()->latest('id')->first()->dibatalkanSistem());
    }

    public function test_pengecekan_otomatis_dibatasi_sekali_per_menit_dan_bisa_dimatikan(): void
    {
        config(['burnbliss.batal_otomatis_saat_request' => true]);
        $this->get('/')->assertOk(); // pengecekan pertama menandai "sudah dicek" selama 60 detik

        $lama = $this->pesanan(OrderStatus::MenungguPembayaran, PaymentMethod::Qris);
        $this->umurkan($lama, 30);
        $this->get('/')->assertOk();
        $this->assertSame(OrderStatus::MenungguPembayaran, $lama->fresh()->status, 'dalam 1 menit tidak dicek ulang');

        $this->travel(61)->seconds();
        config(['burnbliss.batal_otomatis_saat_request' => false]);
        $this->get('/')->assertOk();
        $this->assertSame(OrderStatus::MenungguPembayaran, $lama->fresh()->status, 'saklar mati = tidak membatalkan');

        config(['burnbliss.batal_otomatis_saat_request' => true]);
        $this->get('/')->assertOk();
        $this->assertSame(OrderStatus::Dibatalkan, $lama->fresh()->status);
    }

    public function test_timeline_pelanggan_menjelaskan_pembatalan_otomatis_dan_opsi_filter_sesuai_badge(): void
    {
        $order = $this->pesanan(OrderStatus::MenungguPembayaran);
        $order->statusLogs()->create(['status_baru' => OrderStatus::MenungguPembayaran, 'keterangan' => 'Pesanan dibuat.']);
        $this->umurkan($order, 30);
        $this->artisan('pesanan:batalkan-kedaluwarsa')->assertSuccessful();

        $timeline = app(OrderTimeline::class)->toArray($order->fresh());
        $batal = collect($timeline['timeline'])->firstWhere('state', 'cancelled');
        $this->assertSame('Dibatalkan otomatis karena bukti pembayaran belum diunggah dalam 24 jam.', $batal['keterangan']);

        // Pembatalan manual oleh petugas tetap memakai teks biasa.
        $manual = $this->pesanan(OrderStatus::MenungguPembayaran);
        $this->actingAs($this->koordinator)->postJson($this->url($manual, 'batalkan'))->assertOk();
        $timelineManual = app(OrderTimeline::class)->toArray($manual->fresh());
        $this->assertSame('Pesanan dibatalkan.', collect($timelineManual['timeline'])->firstWhere('state', 'cancelled')['keterangan']);

        // Opsi filter status memakai kata yang sama dengan badge di baris.
        $this->actingAs($this->koordinator)->get('/internal/pesanan')
            ->assertSee('Menunggu bukti')
            ->assertSee('Siap diambil / dikirim');
    }

    public function test_aksi_staf_mengembalikan_kartu_dan_jumlah_chip_tanggal(): void
    {
        $order = $this->pesanan(OrderStatus::Dikonfirmasi);

        $res = $this->actingAs($this->staf)->postJson($this->url($order, 'status'), ['status' => 'diproses'])->assertOk();

        $this->assertStringContainsString('bp-queue-card', $res->json('row'));
        $this->assertStringContainsString('Diproses', $res->json('row'));
        $this->assertSame(1, $res->json('tanggal_counts')['2026-10-22']);
    }

    public function test_admin_melihat_semua_pesanan_beserta_data_pembayaran(): void
    {
        $verifikasi = $this->menungguVerifikasi();
        $dikonfirmasi = $this->pesanan(OrderStatus::Dikonfirmasi, PaymentMethod::Qris, PaymentStatus::Diterima);
        $selesai = $this->pesanan(OrderStatus::Selesai, PaymentMethod::Cash, PaymentStatus::Diterima);

        $this->actingAs($this->koordinator)->get('/internal/pesanan')
            ->assertOk()
            ->assertSee([$verifikasi->kode_pesanan, $dikonfirmasi->kode_pesanan, $selesai->kode_pesanan])
            ->assertSee('Rp 46.000')
            ->assertSee('Verifikasi')
            ->assertSee(['Menunggu Verifikasi', 'Dikonfirmasi', 'Selesai']);
    }

    public function test_daftar_pesanan_koordinator_berupa_baris_dengan_ringkasan_item_dan_aksi_utama(): void
    {
        $verifikasi = $this->menungguVerifikasi();
        $diproses = $this->pesanan(OrderStatus::Diproses);
        $tunai = $this->pesanan(OrderStatus::MenungguPembayaran, PaymentMethod::Cash, PaymentStatus::MenungguPembayaran);
        $transfer = $this->pesanan(OrderStatus::MenungguPembayaran, PaymentMethod::Transfer);
        $tunai->items()->create(['product_variant_id' => $this->variant->id, 'jumlah' => 1, 'harga_satuan' => 23000, 'subtotal' => 23000]);
        $selesai = $this->pesanan(OrderStatus::Selesai, PaymentMethod::Qris, PaymentStatus::Diterima);

        $html = $this->actingAs($this->koordinator)->getJson('/internal/pesanan')->json('html');

        $this->assertStringContainsString('class="bp-order-row"', $html);
        $this->assertStringNotContainsString('<tr', $html);
        $this->assertStringContainsString('Basque Burnt Cheesecake · Original', $html); // satu item: produk · varian
        $this->assertStringContainsString('Basque Burnt Cheesecake +1 item', $html);    // banyak item: item pertama + sisanya
        $this->assertStringContainsString('Menunggu bayar tunai', $html);               // pill sesuai desain
        $this->assertStringContainsString('Menunggu bukti', $html);

        $baris = fn (Order $o) => (string) str($html)->after('id="order-'.$o->kode_pesanan.'"')->before('</article>');
        $this->assertStringContainsString('>Verifikasi<', $baris($verifikasi));
        $this->assertStringContainsString('>Tandai Siap<', $baris($diproses));
        $this->assertStringContainsString('>Detail<', $baris($selesai));
        $this->assertStringContainsString('>Detail<', $baris($transfer));
    }

    public function test_staf_hanya_melihat_antrean_produksi_tanpa_data_keuangan(): void
    {
        $tersembunyi = [
            $this->pesanan(OrderStatus::MenungguPembayaran),
            $this->menungguVerifikasi(),
            $this->pesanan(OrderStatus::Selesai, PaymentMethod::Qris, PaymentStatus::Diterima),
        ];
        $antrean = [
            $this->pesanan(OrderStatus::Dikonfirmasi, PaymentMethod::Qris, PaymentStatus::Diterima),
            $this->pesanan(OrderStatus::Diproses, PaymentMethod::Cash, PaymentStatus::MenungguPembayaran),
            $this->pesanan(OrderStatus::Siap, PaymentMethod::Transfer, PaymentStatus::Diterima),
        ];

        $page = $this->actingAs($this->staf)->get('/internal/pesanan')->assertOk();

        foreach ($antrean as $order) {
            $page->assertSee($order->kode_pesanan);
        }
        foreach ($tersembunyi as $order) {
            $page->assertDontSee($order->kode_pesanan);
        }
        $page->assertDontSee('Rp 46.000')
            ->assertDontSee('Verifikasi')
            ->assertDontSee('Transfer Bank')
            ->assertDontSee('id="orderModal"', false);

        // Filter ke status di luar antrean diabaikan (tetap hanya antrean).
        $json = $this->actingAs($this->staf)->getJson('/internal/pesanan?status=menunggu_verifikasi')->assertOk();
        $this->assertStringNotContainsString($tersembunyi[1]->kode_pesanan, $json->json('html'));
        $this->assertSame(0, $json->json('counts.menunggu_verifikasi'));
        $this->assertSame(3, $json->json('counts.semua'));
    }

    // ── Filter & pencarian (AJAX JSON) ───────────────────────

    public function test_filter_status_dan_pencarian_via_ajax(): void
    {
        $a = $this->pesanan(OrderStatus::Dikonfirmasi, attrs: ['nama_pelanggan' => 'Sinta Wijaya', 'nomor_hp' => '081234567890']);
        $b = $this->pesanan(OrderStatus::Dikonfirmasi, attrs: ['nama_pelanggan' => 'Budi Santoso']);
        $c = $this->menungguVerifikasi();

        $res = $this->actingAs($this->koordinator)->getJson('/internal/pesanan?status=dikonfirmasi')
            ->assertOk()
            ->assertJsonStructure(['html', 'pagination', 'info', 'counts' => ['semua', 'dikonfirmasi', 'menunggu_verifikasi']])
            ->assertJsonPath('counts.semua', 3)
            ->assertJsonPath('counts.dikonfirmasi', 2)
            ->assertJsonPath('info', 'Menampilkan 1–2 dari 2 pesanan');
        $this->assertStringContainsString($a->kode_pesanan, $res->json('html'));
        $this->assertStringNotContainsString($c->kode_pesanan, $res->json('html'));

        $cari = fn (string $q) => $this->actingAs($this->koordinator)->getJson('/internal/pesanan?q='.urlencode($q))->json('html');

        $this->assertStringContainsString($a->kode_pesanan, $cari('sinta'));
        $this->assertStringNotContainsString($b->kode_pesanan, $cari('sinta'));
        $this->assertStringContainsString($b->kode_pesanan, $cari(substr($b->kode_pesanan, -4)));
        $this->assertStringContainsString($a->kode_pesanan, $cari('+62 812-3456'));
        $this->assertStringContainsString('Tidak ada pesanan yang cocok', $cari('tidak-ada-yang-cocok'));
    }

    public function test_pencarian_menemukan_pesanan_lewat_nama_produk_atau_paket(): void
    {
        $biasa = $this->pesanan(OrderStatus::Dikonfirmasi);

        $lain = Product::create(['nama' => 'Pastry Croissant', 'harga' => 15000]);
        $varianLain = $lain->variants()->create(['nama_varian' => 'Plain', 'stok' => 50, 'harga_tambahan' => 0]);
        $croissant = $this->pesanan(OrderStatus::Dikonfirmasi);
        $croissant->items()->delete();
        $croissant->items()->create(['product_variant_id' => $varianLain->id, 'jumlah' => 1, 'harga_satuan' => 15000, 'subtotal' => 15000]);

        $paket = Package::create(['nama' => 'Paket Natal Spesial', 'isi' => '1 Whole', 'harga' => 350000, 'harga_normal' => 380000, 'aktif' => true]);
        $berpaket = $this->pesanan(OrderStatus::Dikonfirmasi);
        $berpaket->items()->delete();
        $berpaket->items()->create(['product_variant_id' => $this->variant->id, 'package_id' => $paket->id, 'jumlah' => 1, 'harga_satuan' => 350000, 'subtotal' => 350000]);

        $cari = fn (string $q) => $this->actingAs($this->koordinator)->getJson('/internal/pesanan?q='.urlencode($q))->json('html');

        $html = $cari('croissant');
        $this->assertStringContainsString($croissant->kode_pesanan, $html);
        $this->assertStringNotContainsString($biasa->kode_pesanan, $html);

        $html = $cari('basque');
        $this->assertStringContainsString($biasa->kode_pesanan, $html);
        $this->assertStringNotContainsString($croissant->kode_pesanan, $html);

        $html = $cari('natal spesial');
        $this->assertStringContainsString($berpaket->kode_pesanan, $html);
        $this->assertStringNotContainsString($croissant->kode_pesanan, $html);

        // Produk yang sudah dihapus (soft delete) tetap bisa dicari lewat riwayat pesanan.
        $lain->delete();
        $this->assertStringContainsString($croissant->kode_pesanan, $cari('croissant'));

        // Karakter _ dianggap huruf biasa, bukan pola "satu karakter apa saja".
        $this->assertStringContainsString('Tidak ada pesanan yang cocok', $cari('_'));
    }

    // ── Verifikasi pembayaran ────────────────────────────────

    public function test_terima_pembayaran_mengkonfirmasi_pesanan(): void
    {
        $order = $this->menungguVerifikasi();

        $this->actingAs($this->koordinator)
            ->postJson($this->url($order, 'verifikasi'), ['keputusan' => 'terima'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('order.status', 'dikonfirmasi')
            ->assertJsonPath('counts.dikonfirmasi', 1)
            ->assertJsonPath('counts.menunggu_verifikasi', 0)
            ->assertSee('Mulai Produksi');

        $order->refresh()->load('payments', 'statusLogs');
        $payment = $order->payments->sole();

        $this->assertSame(OrderStatus::Dikonfirmasi, $order->status);
        $this->assertSame(PaymentStatus::Diterima, $payment->status);
        $this->assertSame($this->koordinator->id, $payment->diverifikasi_oleh);
        $this->assertNotNull($payment->diverifikasi_pada);

        $log = $order->statusLogs->sole();
        $this->assertSame(OrderStatus::MenungguVerifikasi, $log->status_lama);
        $this->assertSame(OrderStatus::Dikonfirmasi, $log->status_baru);
        $this->assertSame($this->koordinator->id, $log->created_by);
    }

    public function test_tolak_pembayaran_wajib_menyertakan_alasan(): void
    {
        $order = $this->menungguVerifikasi();

        $this->actingAs($this->koordinator)
            ->postJson($this->url($order, 'verifikasi'), ['keputusan' => 'tolak'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['catatan' => 'Alasan penolakan wajib diisi.']);

        $this->assertSame(OrderStatus::MenungguVerifikasi, $order->fresh()->status);

        // Menerima tidak butuh catatan.
        $this->actingAs($this->koordinator)
            ->postJson($this->url($order, 'verifikasi'), ['keputusan' => 'terima'])
            ->assertOk();
    }

    public function test_tolak_pembayaran_lalu_pelanggan_bisa_unggah_ulang(): void
    {
        $order = $this->menungguVerifikasi();

        $this->actingAs($this->koordinator)
            ->postJson($this->url($order, 'verifikasi'), ['keputusan' => 'tolak', 'catatan' => 'Nominal transfer kurang Rp 1.000'])
            ->assertOk()
            ->assertJsonPath('order.status', 'menunggu_pembayaran');

        $order->refresh();
        $payment = $order->payments()->sole();
        $this->assertSame(OrderStatus::MenungguPembayaran, $order->status);
        $this->assertSame(PaymentStatus::Ditolak, $payment->status);
        $this->assertSame('Nominal transfer kurang Rp 1.000', $payment->catatan);
        $this->assertStringContainsString('Nominal transfer kurang', $order->statusLogs()->sole()->keterangan);

        // Pelanggan (session pemilik pesanan) mengunggah ulang bukti.
        $this->withSession([OrderAccess::SESSION_KEY => [$order->kode_pesanan]])
            ->post("/checkout/{$order->kode_pesanan}/pembayaran", [
                'bukti' => UploadedFile::fake()->image('bukti-baru.jpg', 400, 600)->size(300),
            ])
            ->assertRedirect("/checkout/{$order->kode_pesanan}/selesai");

        $this->assertSame(OrderStatus::MenungguVerifikasi, $order->fresh()->status);
        $this->assertSame(
            [PaymentStatus::Ditolak, PaymentStatus::MenungguVerifikasi],
            $order->payments()->orderBy('id')->get()->pluck('status')->all(),
        );
    }

    public function test_verifikasi_ditolak_jika_pesanan_tidak_menunggu_verifikasi(): void
    {
        $order = $this->pesanan(OrderStatus::Dikonfirmasi, PaymentMethod::Transfer, PaymentStatus::Diterima);

        $this->actingAs($this->koordinator)
            ->postJson($this->url($order, 'verifikasi'), ['keputusan' => 'terima'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');

        $this->actingAs($this->koordinator)
            ->postJson($this->url($this->menungguVerifikasi(), 'verifikasi'), ['keputusan' => 'mungkin'])
            ->assertJsonValidationErrors(['keputusan' => 'Keputusan verifikasi tidak valid.']);
    }

    public function test_detail_pesanan_untuk_modal(): void
    {
        $order = $this->menungguVerifikasi();
        $paymentId = $order->payments()->value('id');

        $this->actingAs($this->koordinator)->getJson($this->url($order))
            ->assertOk()
            ->assertJsonPath('kode', $order->kode_pesanan)
            ->assertJsonPath('total_formatted', 'Rp 46.000')
            ->assertJsonPath('items.0.nama', 'Original')
            ->assertJsonPath('payment.status', 'menunggu_verifikasi')
            ->assertJsonPath('payment.bukti_url', route('internal.payments.proof', $paymentId))
            ->assertJsonPath('bisa_verifikasi', true)
            ->assertJsonPath('pembayaran_ket', 'Transfer Bank · bukti sudah diunggah')
            ->assertJsonPath('pengambilan', 'Ambil di toko · Kamis, 22 Okt 2026')
            ->assertJsonPath('status_label', 'Menunggu Verifikasi')
            ->assertJsonPath('aksi', []);
    }

    // ── Bukti pembayaran privat ──────────────────────────────

    public function test_bukti_pembayaran_disimpan_privat_dan_hanya_untuk_admin_koordinator(): void
    {
        $order = $this->menungguVerifikasi();
        $payment = $order->payments()->sole();
        $url = "/internal/pembayaran/{$payment->id}/bukti";

        Storage::disk('public')->assertMissing($payment->bukti_transfer);

        $this->actingAs($this->koordinator)->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('private', $this->actingAs($this->koordinator)->get($url)->assertOk()->headers->get('Cache-Control'));

        $this->actingAs($this->staf)->get($url)->assertForbidden();
    }

    public function test_staf_tidak_bisa_verifikasi_maupun_melihat_data_pembayaran(): void
    {
        $order = $this->menungguVerifikasi();

        $this->actingAs($this->staf)
            ->postJson($this->url($order, 'verifikasi'), ['keputusan' => 'terima'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Hanya Koordinator yang dapat memverifikasi pembayaran.');
        $this->actingAs($this->staf)->getJson($this->url($order))->assertForbidden();

        $this->assertSame(OrderStatus::MenungguVerifikasi, $order->fresh()->status);
        $this->assertSame(PaymentStatus::MenungguVerifikasi, $order->payments()->sole()->status);
    }

    // ── Alur status produksi ─────────────────────────────────

    public function test_status_produksi_berurutan_sampai_selesai(): void
    {
        $order = $this->pesanan(OrderStatus::Dikonfirmasi, PaymentMethod::Qris, PaymentStatus::Diterima);

        foreach (['diproses' => 'Tandai Siap', 'siap' => 'Selesaikan', 'selesai' => null] as $status => $tombolBerikutnya) {
            $res = $this->actingAs($this->staf)
                ->postJson($this->url($order, 'status'), ['status' => $status])
                ->assertOk()
                ->assertJsonPath('order.status', $status);

            if ($tombolBerikutnya) {
                $this->assertStringContainsString($tombolBerikutnya, $res->json('row'));
            }
        }

        $order->refresh();
        $this->assertSame(OrderStatus::Selesai, $order->status);
        $this->assertSame(
            [['dikonfirmasi', 'diproses'], ['diproses', 'siap'], ['siap', 'selesai']],
            $order->statusLogs->map(fn ($l) => [$l->status_lama->value, $l->status_baru->value])->all(),
        );
        $this->assertSame([$this->staf->id], $order->statusLogs->pluck('created_by')->unique()->values()->all());
    }

    public function test_status_produksi_tidak_boleh_loncat_atau_mundur(): void
    {
        $dikonfirmasi = $this->pesanan(OrderStatus::Dikonfirmasi);
        $siap = $this->pesanan(OrderStatus::Siap);
        $belumBayar = $this->pesanan(OrderStatus::MenungguPembayaran);

        $kirim = fn (Order $o, string $status) => $this->actingAs($this->koordinator)->postJson($this->url($o, 'status'), ['status' => $status]);

        $kirim($dikonfirmasi, 'siap')->assertUnprocessable()->assertJsonValidationErrors('status');     // loncat
        $kirim($dikonfirmasi, 'selesai')->assertUnprocessable();                                         // loncat
        $kirim($siap, 'diproses')->assertUnprocessable();                                                // mundur
        $kirim($belumBayar, 'diproses')->assertUnprocessable();                                          // belum dibayar
        $kirim($dikonfirmasi, 'dibatalkan')
            ->assertJsonValidationErrors(['status' => 'Status tujuan harus salah satu langkah produksi: Diproses, Siap, atau Selesai.']);

        $this->assertSame(OrderStatus::Dikonfirmasi, $dikonfirmasi->fresh()->status);
        $this->assertSame(OrderStatus::Siap, $siap->fresh()->status);
        $this->assertSame(OrderStatus::MenungguPembayaran, $belumBayar->fresh()->status);
        $this->assertDatabaseCount('order_status_logs', 0);
    }

    public function test_staf_tidak_bisa_mengubah_pesanan_di_luar_antrean_produksi(): void
    {
        $verifikasi = $this->menungguVerifikasi();
        $selesai = $this->pesanan(OrderStatus::Selesai);

        $this->actingAs($this->staf)->postJson($this->url($verifikasi, 'status'), ['status' => 'diproses'])
            ->assertForbidden()
            ->assertJsonPath('message', 'Pesanan ini belum masuk antrean produksi.');
        $this->actingAs($this->staf)->postJson($this->url($selesai, 'status'), ['status' => 'selesai'])->assertForbidden();
    }

    // ── Tunai ────────────────────────────────────────────────

    public function test_tandai_lunas_tunai_saat_pesanan_siap(): void
    {
        $order = $this->pesanan(OrderStatus::Siap, PaymentMethod::Cash, PaymentStatus::MenungguPembayaran);

        $this->actingAs($this->koordinator)->get('/internal/pesanan')->assertSee('Tandai Lunas');

        $res = $this->actingAs($this->koordinator)->postJson($this->url($order, 'lunas'))
            ->assertOk()
            ->assertJsonPath('message', "Pembayaran tunai {$order->kode_pesanan} ditandai lunas.");
        $this->assertStringNotContainsString('Tandai Lunas', $res->json('row'));

        $payment = $order->payments()->sole();
        $this->assertSame(PaymentStatus::Diterima, $payment->status);
        $this->assertSame($this->koordinator->id, $payment->diverifikasi_oleh);
        $this->assertSame(OrderStatus::Siap, $order->fresh()->status); // status pesanan tidak berubah

        $this->actingAs($this->koordinator)->postJson($this->url($order, 'lunas'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status' => "Pembayaran tunai {$order->kode_pesanan} sudah ditandai lunas."]);
    }

    public function test_tandai_lunas_hanya_untuk_tunai_yang_siap_atau_selesai(): void
    {
        $tunaiBelumSiap = $this->pesanan(OrderStatus::Dikonfirmasi, PaymentMethod::Cash, PaymentStatus::MenungguPembayaran);
        $transferSiap = $this->pesanan(OrderStatus::Siap, PaymentMethod::Transfer, PaymentStatus::Diterima);
        $tunaiSelesai = $this->pesanan(OrderStatus::Selesai, PaymentMethod::Cash, PaymentStatus::MenungguPembayaran);

        $this->actingAs($this->koordinator)->get('/internal/pesanan')
            ->assertSee('Tandai Lunas'); // untuk $tunaiSelesai

        $this->actingAs($this->koordinator)->postJson($this->url($tunaiBelumSiap, 'lunas'))->assertUnprocessable();
        $this->actingAs($this->koordinator)->postJson($this->url($transferSiap, 'lunas'))
            ->assertJsonValidationErrors(['status' => "Pesanan {$transferSiap->kode_pesanan} bukan pesanan tunai."]);
        $this->actingAs($this->koordinator)->postJson($this->url($tunaiSelesai, 'lunas'))->assertOk();
    }

    public function test_staf_kasir_bisa_menandai_lunas_tunai_saat_serah_terima(): void
    {
        $siap = $this->pesanan(OrderStatus::Siap, PaymentMethod::Cash, PaymentStatus::MenungguPembayaran);
        $selesai = $this->pesanan(OrderStatus::Selesai, PaymentMethod::Cash, PaymentStatus::MenungguPembayaran);

        $this->actingAs($this->staf)->get('/internal/pesanan')
            ->assertSee($siap->kode_pesanan)
            ->assertSee('Tandai Lunas')
            ->assertSee('sebesar Rp 46.000'); // kasir perlu tahu nominal yang ditagih

        $res = $this->actingAs($this->staf)->postJson($this->url($siap, 'lunas'))->assertOk();
        $this->assertStringNotContainsString('Tandai Lunas', $res->json('row'));
        // Kasir tetap tidak melihat kolom pembayaran di baris yang dikembalikan.
        $this->assertStringNotContainsString('Rp 46.000', $res->json('row'));

        $payment = $siap->payments()->sole();
        $this->assertSame(PaymentStatus::Diterima, $payment->status);
        $this->assertSame($this->staf->id, $payment->diverifikasi_oleh);

        // Pesanan yang terlanjur diselesaikan sebelum ditandai lunas tetap bisa dilunasi kasir.
        $this->actingAs($this->staf)->postJson($this->url($selesai, 'lunas'))->assertOk();
        $this->assertSame(PaymentStatus::Diterima, $selesai->payments()->sole()->status);
    }

    public function test_staf_tetap_tidak_bisa_verifikasi_transfer_atau_melihat_bukti_walau_boleh_menandai_lunas(): void
    {
        $transfer = $this->menungguVerifikasi();
        $paymentId = $transfer->payments()->value('id');
        $tunaiBelumSiap = $this->pesanan(OrderStatus::Diproses, PaymentMethod::Cash, PaymentStatus::MenungguPembayaran);

        $this->actingAs($this->staf)->postJson($this->url($transfer, 'verifikasi'), ['keputusan' => 'terima'])->assertForbidden();
        $this->actingAs($this->staf)->get("/internal/pembayaran/{$paymentId}/bukti")->assertForbidden();
        $this->actingAs($this->staf)->getJson($this->url($transfer))->assertForbidden();

        // Belum siap diserahkan -> belum boleh ditandai lunas.
        $this->actingAs($this->staf)->postJson($this->url($tunaiBelumSiap, 'lunas'))
            ->assertForbidden()
            ->assertJsonPath('message', 'Pembayaran tunai baru bisa ditandai lunas saat pesanan Siap Diambil/Dikirim atau Selesai.');

        // Pesanan non-tunai yang Siap ditolak oleh aturan bisnis (bukan tunai).
        $transferSiap = $this->pesanan(OrderStatus::Siap, PaymentMethod::Transfer, PaymentStatus::Diterima);
        $this->actingAs($this->staf)->postJson($this->url($transferSiap, 'lunas'))->assertUnprocessable();

        $this->assertSame(OrderStatus::MenungguVerifikasi, $transfer->fresh()->status);
        $this->assertSame(PaymentStatus::MenungguPembayaran, $tunaiBelumSiap->payments()->sole()->status);
    }
}
