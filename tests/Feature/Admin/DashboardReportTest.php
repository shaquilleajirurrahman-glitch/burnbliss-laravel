<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ShippingMethod;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardReportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $koordinator;

    private User $staf;

    private ProductVariant $original; // Rp 23.000

    private ProductVariant $oreo;     // Rp 25.000

    /** @var array<string, Order> */
    private array $o = [];

    private int $urutan = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Selasa, 20 Oktober 2026 10:00 WIB.
        $this->travelTo(CarbonImmutable::parse('2026-10-20 10:00:00'));

        $this->admin = User::factory()->role(UserRole::Admin)->create();
        $this->koordinator = User::factory()->role(UserRole::Koordinator)->create();
        $this->staf = User::factory()->role(UserRole::Staf)->create();

        $product = Product::create(['nama' => 'Basque Burnt Cheesecake', 'harga' => 23000]);
        $this->original = $product->variants()->create(['nama_varian' => 'Original', 'stok' => 99, 'harga_tambahan' => 0]);
        $this->oreo = $product->variants()->create(['nama_varian' => 'Oreo', 'stok' => 99, 'harga_tambahan' => 2000]);

        // Lunas (dihitung):
        $this->o['A'] = $this->pesanan('2026-10-20 08:00', OrderStatus::Dikonfirmasi, PaymentStatus::Diterima, [$this->original->id => 2], hp: '081111111111'); // 46.000
        $this->o['C'] = $this->pesanan('2026-10-05 12:00', OrderStatus::Selesai, PaymentStatus::Diterima, [$this->original->id => 1, $this->oreo->id => 2], hp: '081111111111'); // 73.000 (pelanggan sama dgn A)
        $this->o['D'] = $this->pesanan('2026-10-10 15:00', OrderStatus::Diproses, PaymentStatus::Diterima, [$this->oreo->id => 1]); // 25.000 (sedang diproduksi tetap dihitung)
        $this->o['E'] = $this->pesanan('2026-09-28 09:00', OrderStatus::Selesai, PaymentStatus::Diterima, [$this->original->id => 3]); // 69.000 (bulan lalu)

        // Belum lunas (tidak dihitung):
        $this->o['B'] = $this->pesanan('2026-10-20 09:00', OrderStatus::MenungguVerifikasi, PaymentStatus::MenungguVerifikasi, [$this->oreo->id => 1]);
        $this->o['F'] = $this->pesanan('2026-10-12 11:00', OrderStatus::MenungguPembayaran, null, [$this->original->id => 1]);
        $this->o['G'] = $this->pesanan('2026-10-15 16:00', OrderStatus::Siap, PaymentStatus::MenungguPembayaran, [$this->oreo->id => 2], PaymentMethod::Cash);
    }

    /**
     * @param  array<int, int>  $items  variant_id => jumlah
     */
    private function pesanan(
        string $dibuat,
        OrderStatus $status,
        ?PaymentStatus $bayar,
        array $items,
        PaymentMethod $metode = PaymentMethod::Transfer,
        ?string $nama = null,
        ?string $hp = null,
    ): Order {
        $this->urutan++;
        $harga = [$this->original->id => 23000, $this->oreo->id => 25000];
        $total = collect($items)->sum(fn ($qty, $id) => $harga[$id] * $qty);

        $order = Order::create([
            'kode_pesanan' => sprintf('BNB-2026-R%05d', $this->urutan),
            'nama_pelanggan' => $nama ?? "Pelanggan {$this->urutan}",
            'nomor_hp' => $hp ?? sprintf('0813%08d', $this->urutan),
            'total_harga' => $total,
            'status' => $status,
            'metode_pengiriman' => ShippingMethod::AmbilSendiri,
            'metode_pembayaran' => $metode,
            'tanggal_ambil' => '2026-10-25',
        ]);
        $order->forceFill(['created_at' => CarbonImmutable::parse($dibuat)])->save();

        foreach ($items as $id => $qty) {
            $order->items()->create(['product_variant_id' => $id, 'jumlah' => $qty, 'harga_satuan' => $harga[$id], 'subtotal' => $harga[$id] * $qty]);
        }

        if ($bayar) {
            $order->payments()->create(['metode' => $metode, 'jumlah' => $total, 'status' => $bayar]);
        }

        return $order;
    }

    /**
     * Baris data CSV (tanpa BOM & tanpa header).
     *
     * @return list<list<string>>
     */
    private function csv(string $isi): array
    {
        $baris = array_map(fn ($b) => str_getcsv($b, ',', '"', ''), explode("\n", trim(ltrim($isi, "\xEF\xBB\xBF"))));
        array_shift($baris);

        return $baris;
    }

    // ── Akses ────────────────────────────────────────────────

    public function test_dashboard_dan_laporan_hanya_untuk_koordinator(): void
    {
        $urls = ['/internal/dashboard', '/internal/laporan', '/internal/laporan/export'];

        // Tamu dicek lebih dulu: actingAs() berlaku untuk request-request berikutnya dalam test.
        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/login');
        }

        foreach ($urls as $url) {
            $this->actingAs($this->staf)->get($url)->assertForbidden();
            $this->actingAs($this->koordinator)->get($url)->assertOk();
        }

        // Admin tidak boleh melihat omzet/laporan: dashboard dialihkan ke pengguna, sisanya 403.
        $this->actingAs($this->admin)->get('/internal/dashboard')->assertRedirect('/internal/pengguna');
        $this->actingAs($this->admin)->get('/internal/laporan')->assertForbidden();
        $this->actingAs($this->admin)->getJson('/internal/laporan')->assertForbidden();
        $this->actingAs($this->admin)->get('/internal/laporan/export')->assertForbidden();
    }

    public function test_navbar_menampilkan_dashboard_dan_laporan_sesuai_role(): void
    {
        $this->actingAs($this->koordinator)->get('/internal/pesanan')->assertSee('/internal/dashboard')->assertSee('/internal/laporan');
        $this->actingAs($this->staf)->get('/internal/pesanan')->assertDontSee('/internal/dashboard')->assertDontSee('/internal/laporan');

        $nav = $this->actingAs($this->admin)->get('/internal/pengguna')->assertOk()->getContent();
        $this->assertStringNotContainsString('/internal/dashboard', $nav);
        $this->assertStringNotContainsString('/internal/laporan', $nav);
        $this->assertStringNotContainsString('/internal/pesanan', $nav);
    }

    public function test_dashboard_mengirim_data_mingguan_dan_per_varian_untuk_chart(): void
    {
        $res = $this->actingAs($this->koordinator)->get('/internal/dashboard')->assertOk();
        $minggu = $res->viewData('dataMingguan');
        $varian = $res->viewData('dataVarian');

        // 8 minggu (Senin–Minggu) berakhir di minggu 19–25 Okt 2026.
        // Lunas: E 28 Sep (W5) 69.000 | C 5 Okt + D 10 Okt (W6) 98.000 | A 20 Okt (W8) 46.000.
        $this->assertCount(8, $minggu['labels']);
        $this->assertSame([0, 0, 0, 0, 69000, 98000, 0, 46000], $minggu['omzet']);
        $this->assertSame([0, 0, 0, 0, 1, 2, 0, 1], $minggu['jumlah']);
        $this->assertSame('Pesanan lunas', $minggu['jumlahLabel']);
        $this->assertSame('5–11 Okt', $minggu['labels'][5]);
        $this->assertSame('19–25 Okt', $minggu['labels'][7]);
        $this->assertSame(213000, $minggu['total']);

        // Per varian pada 8 minggu yang sama: Original 2+1+3 = 6 pcs, Oreo 2+1 = 3 pcs.
        $this->assertSame(['Original', 'Oreo'], $varian['labels']);
        $this->assertSame([138000, 75000], $varian['omzet']);
        $this->assertSame([6, 3], $varian['jumlah']);
        $this->assertSame('Pcs terjual', $varian['jumlahLabel']);
        $this->assertSame(213000, $varian['total']); // konsisten dengan total mingguan
    }

    public function test_data_chart_ikut_dikirim_ke_halaman_sebagai_json_untuk_dropdown(): void
    {
        $html = $this->actingAs($this->koordinator)->get('/internal/dashboard')->assertOk()->getContent();

        $this->assertSame(1, preg_match("/data-chart='([^']*)'/", $html, $m), 'Atribut data-chart tidak ditemukan.');
        $json = json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame(['mingguan', 'bulanan', 'tahunan', 'varian'], array_keys($json));
        $this->assertSame([0, 0, 0, 0, 69000, 98000, 0, 46000], $json['mingguan']['omzet']);
        $this->assertSame(['Original', 'Oreo'], $json['varian']['labels']);
        $this->assertSame([6, 3], $json['varian']['jumlah']);
    }

    public function test_dashboard_mengirim_data_bulanan_12_bulan_dan_tahunan_5_tahun(): void
    {
        $res = $this->actingAs($this->koordinator)->get('/internal/dashboard')->assertOk();
        $bulan = $res->viewData('dataBulanan');
        $tahun = $res->viewData('dataTahunan');

        // 12 bulan berakhir Okt 2026 (Nov 2025 … Okt 2026). Lunas: E 28 Sep = 69.000 | A, C, D di Okt = 144.000.
        $this->assertCount(12, $bulan['labels']);
        $this->assertSame('Nov 2025', $bulan['labels'][0]);
        $this->assertSame('Sep 2026', $bulan['labels'][10]);
        $this->assertSame('Okt 2026', $bulan['labels'][11]);
        $this->assertSame([...array_fill(0, 10, 0), 69000, 144000], $bulan['omzet']);
        $this->assertSame([...array_fill(0, 10, 0), 1, 3], $bulan['jumlah']);
        $this->assertSame(213000, $bulan['total']);
        $this->assertSame('Pesanan lunas', $bulan['jumlahLabel']);

        // 5 tahun berakhir 2026: seluruh penjualan jatuh di 2026.
        $this->assertSame(['2022', '2023', '2024', '2025', '2026'], $tahun['labels']);
        $this->assertSame([0, 0, 0, 0, 213000], $tahun['omzet']);
        $this->assertSame([0, 0, 0, 0, 4], $tahun['jumlah']);
        $this->assertSame(213000, $tahun['total']);
    }

    public function test_pergantian_tahun_dan_bulan_dikelompokkan_dengan_benar(): void
    {
        // Pesanan lunas 31 Des 2025 dan 1 Jan 2026 jatuh di bulan dan tahun yang berbeda.
        $this->pesanan('2025-12-31 23:00', OrderStatus::Selesai, PaymentStatus::Diterima, [$this->original->id => 1]); // 23.000
        $this->pesanan('2026-01-01 01:00', OrderStatus::Selesai, PaymentStatus::Diterima, [$this->original->id => 2]); // 46.000

        $res = $this->actingAs($this->koordinator)->get('/internal/dashboard')->assertOk();
        $bulan = $res->viewData('dataBulanan');
        $tahun = $res->viewData('dataTahunan');

        $this->assertSame(23000, $bulan['omzet'][1]);   // Des 2025
        $this->assertSame(46000, $bulan['omzet'][2]);   // Jan 2026
        $this->assertSame(23000, $tahun['omzet'][3]);   // 2025
        $this->assertSame(213000 + 46000, $tahun['omzet'][4]); // 2026
    }

    public function test_varian_baru_tanpa_penjualan_tetap_tampil_dan_varian_terhapus_tanpa_penjualan_disembunyikan(): void
    {
        $product = Product::first();
        $product->variants()->create(['nama_varian' => 'Matcha', 'stok' => 9, 'harga_tambahan' => 2000]);
        $lama = $product->variants()->create(['nama_varian' => 'Brownie Lama', 'stok' => 9, 'harga_tambahan' => 0]);
        $lama->delete();

        $varian = $this->actingAs($this->koordinator)->get('/internal/dashboard')->viewData('dataVarian');

        $this->assertSame(['Original', 'Oreo', 'Matcha'], $varian['labels']);
        $this->assertSame([138000, 75000, 0], $varian['omzet']);
    }

    public function test_dashboard_memuat_canvas_dropdown_dan_chartjs(): void
    {
        $this->actingAs($this->koordinator)->get('/internal/dashboard')
            ->assertOk()
            ->assertSee('id="salesChart"', false)
            ->assertSee('id="chartView"', false)
            ->assertSee('<option value="mingguan" selected>Mingguan</option>', false)
            ->assertSee('<option value="bulanan">Bulanan</option>', false)
            ->assertSee('<option value="tahunan">Tahunan</option>', false)
            ->assertSee('<option value="varian">Per Produk</option>', false)
            ->assertSee('chart.js@4', false)
            ->assertSee('js/admin-dashboard.js', false);
    }

    // ── Dashboard ────────────────────────────────────────────

    public function test_dashboard_menampilkan_angka_yang_benar(): void
    {
        $this->actingAs($this->koordinator)->get('/internal/dashboard')
            ->assertOk()
            ->assertViewHas('pesananHariIni', 2)       // A & B dibuat hari ini
            ->assertViewHas('menungguVerifikasi', 1)   // B
            ->assertViewHas('omzetBulanIni', 144000)   // A 46.000 + C 73.000 + D 25.000
            ->assertViewHas('pelangganUnik', 6)        // A & C nomor HP sama
            ->assertViewHas('antreanProduksi', 3)      // A dikonfirmasi, D diproses, G siap
            ->assertSee('Rp 144.000')
            ->assertSee('Omzet Oktober 2026');
    }

    public function test_dashboard_menampilkan_5_pesanan_terbaru(): void
    {
        $page = $this->actingAs($this->koordinator)->get('/internal/dashboard')->assertOk();

        // Urut tanggal dibuat terbaru: B (20/10 09:00), A (20/10 08:00), G (15/10), F (12/10), D (10/10).
        $page->assertSeeInOrder(array_map(fn ($k) => $this->o[$k]->kode_pesanan, ['B', 'A', 'G', 'F', 'D']));
        $page->assertDontSee($this->o['C']->kode_pesanan)->assertDontSee($this->o['E']->kode_pesanan);
    }

    // ── Laporan ──────────────────────────────────────────────

    public function test_laporan_default_bulan_ini_hanya_pesanan_lunas(): void
    {
        $page = $this->actingAs($this->koordinator)->get('/internal/laporan')->assertOk();

        $page->assertViewHas('ringkasan', ['jumlah_pesanan' => 3, 'total_pcs' => 6, 'total_pendapatan' => 144000])
            ->assertSee('Rp 144.000')
            ->assertSeeInOrder([$this->o['C']->kode_pesanan, $this->o['D']->kode_pesanan, $this->o['A']->kode_pesanan])
            ->assertDontSee($this->o['B']->kode_pesanan)  // menunggu verifikasi
            ->assertDontSee($this->o['F']->kode_pesanan)  // belum bayar
            ->assertDontSee($this->o['G']->kode_pesanan)  // tunai belum lunas
            ->assertDontSee($this->o['E']->kode_pesanan); // bulan lalu
    }

    public function test_omzet_dashboard_sama_dengan_grand_total_laporan_bulan_ini(): void
    {
        $omzet = $this->actingAs($this->koordinator)->get('/internal/dashboard')->viewData('omzetBulanIni');
        $laporan = $this->actingAs($this->koordinator)->getJson('/internal/laporan?dari=2026-10-01&sampai=2026-10-31');

        $this->assertSame($omzet, $laporan->json('ringkasan.total_pendapatan'));
    }

    public function test_laporan_memfilter_tanggal_dan_varian_via_ajax(): void
    {
        $this->actingAs($this->koordinator)->getJson('/internal/laporan?dari=2026-09-01&sampai=2026-09-30')
            ->assertOk()
            ->assertJsonStructure(['html', 'export_url', 'ringkasan' => ['jumlah_pesanan', 'total_pcs', 'total_pendapatan', 'total_pendapatan_formatted']])
            ->assertJsonPath('ringkasan.total_pendapatan', 69000)
            ->assertJsonPath('ringkasan.total_pendapatan_formatted', 'Rp 69.000');

        $rentang = $this->actingAs($this->koordinator)->getJson('/internal/laporan?dari=2026-10-06&sampai=2026-10-31');
        $this->assertSame(71000, $rentang->json('ringkasan.total_pendapatan')); // D + A
        $this->assertStringNotContainsString($this->o['C']->kode_pesanan, $rentang->json('html'));

        $oreo = $this->actingAs($this->koordinator)->getJson("/internal/laporan?dari=2026-10-01&sampai=2026-10-31&varian={$this->oreo->id}")
            ->assertJsonPath('ringkasan.total_pcs', 3)              // C 2 pcs + D 1 pcs
            ->assertJsonPath('ringkasan.total_pendapatan', 75000);
        $this->assertStringNotContainsString($this->o['A']->kode_pesanan, $oreo->json('html')); // A hanya Original
        $this->assertStringContainsString(
            "dari=2026-10-01&amp;sampai=2026-10-31&amp;varian={$this->oreo->id}",
            e($oreo->json('export_url')),
        );
    }

    public function test_laporan_memvalidasi_filter(): void
    {
        $this->actingAs($this->koordinator)->getJson('/internal/laporan?dari=2026-10-20&sampai=2026-10-01')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['sampai' => 'Tanggal akhir tidak boleh sebelum tanggal awal.']);
        $this->actingAs($this->koordinator)->getJson('/internal/laporan?varian=9999')->assertJsonValidationErrors('varian');

        // Non-AJAX: kembali ke laporan default (bukan redirect berulang ke URL yang sama).
        $this->actingAs($this->koordinator)->get('/internal/laporan?dari=salah')
            ->assertRedirect(route('internal.reports.index'));
    }

    // ── Ekspor CSV ───────────────────────────────────────────

    public function test_ekspor_csv_mengikuti_filter_dan_bisa_diunduh(): void
    {
        $res = $this->actingAs($this->koordinator)->get('/internal/laporan/export?dari=2026-10-01&sampai=2026-10-20');

        $res->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertDownload('laporan-penjualan-2026-10-20.csv');

        $isi = $res->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi); // BOM untuk Excel
        $this->assertStringContainsString('Tanggal,"Kode Pesanan","Nama Pelanggan",Varian,"Jumlah Terjual","Harga Satuan","Total Pendapatan"', $isi);

        $baris = $this->csv($isi);
        $this->assertCount(5, $baris); // 4 item lunas + baris GRAND TOTAL
        $this->assertSame(['2026-10-05', $this->o['C']->kode_pesanan, 'Pelanggan 2', 'Original', '1', '23000', '23000'], $baris[0]);
        $this->assertSame(['GRAND TOTAL', '', '', '', '6', '', '144000'], end($baris));

        // Filter varian ikut berlaku di CSV.
        $oreo = $this->csv($this->actingAs($this->koordinator)
            ->get("/internal/laporan/export?dari=2026-10-01&sampai=2026-10-20&varian={$this->oreo->id}")->streamedContent());
        $this->assertSame(['Oreo', 'Oreo'], array_column(array_slice($oreo, 0, -1), 3));
        $this->assertSame('75000', end($oreo)[6]);
    }

    public function test_ekspor_csv_mencegah_formula_injection_dari_nama_pelanggan(): void
    {
        $this->pesanan('2026-10-18 10:00', OrderStatus::Selesai, PaymentStatus::Diterima, [$this->original->id => 1], nama: '=HYPERLINK("http://jahat.test","Klik")');

        $isi = $this->actingAs($this->koordinator)->get('/internal/laporan/export?dari=2026-10-18&sampai=2026-10-18')->streamedContent();

        $this->assertSame('\'=HYPERLINK("http://jahat.test","Klik")', $this->csv($isi)[0][2]);
    }
}
