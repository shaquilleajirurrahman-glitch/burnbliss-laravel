<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\SalesReport;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Dashboard penjualan (omzet, antrean, grafik mingguan/per produk). Hanya Koordinator.
 * Admin tidak berhak melihat omzet: dialihkan ke daftar pengguna; Staf mendapat 403.
 */
class DashboardController extends Controller
{
    /** Jumlah periode terakhir pada tiap tampilan grafik (termasuk periode berjalan). */
    private const MINGGU_GRAFIK = 8;

    private const BULAN_GRAFIK = 12;

    private const TAHUN_GRAFIK = 5;

    public function index(Request $request, SalesReport $report): View|RedirectResponse
    {
        if ($request->user()->role === UserRole::Admin) {
            return redirect()->route('internal.users.index');
        }

        Gate::authorize('viewFinancials', Order::class);

        $hariIni = CarbonImmutable::today();
        $perVarian = $report->penjualanPerVarian(
            $hariIni->startOfWeek()->subWeeks(self::MINGGU_GRAFIK - 1),
            $hariIni->endOfWeek(),
        );

        return view('admin.dashboard', [
            'hariIni' => $hariIni,
            'pesananHariIni' => Order::whereDate('created_at', $hariIni)->count(),
            'menungguVerifikasi' => Order::where('status', OrderStatus::MenungguVerifikasi)->count(),
            'antreanProduksi' => Order::whereIn('status', OrderStatus::antreanProduksi())->count(),
            'omzetBulanIni' => $report->omzet($hariIni->startOfMonth(), $hariIni->endOfMonth()),
            'pelangganUnik' => Order::distinct()->count('nomor_hp'),
            'pesananTerbaru' => Order::latest()->latest('id')->limit(5)->get(),
            // Dataset grafik; dropdown "Tampilan" di view memilih salah satunya (lihat admin-dashboard.js).
            'dataMingguan' => $this->deret($report->penjualanPerPeriode($hariIni, 'minggu', self::MINGGU_GRAFIK), 'Omzet per minggu ('.self::MINGGU_GRAFIK.' minggu terakhir)'),
            'dataBulanan' => $this->deret($report->penjualanPerPeriode($hariIni, 'bulan', self::BULAN_GRAFIK), 'Omzet per bulan ('.self::BULAN_GRAFIK.' bulan terakhir)'),
            'dataTahunan' => $this->deret($report->penjualanPerPeriode($hariIni, 'tahun', self::TAHUN_GRAFIK), 'Omzet per tahun ('.self::TAHUN_GRAFIK.' tahun terakhir)'),
            'dataVarian' => [
                'judul' => 'Penjualan per produk ('.self::MINGGU_GRAFIK.' minggu terakhir)',
                'labels' => $perVarian->pluck('nama')->all(),
                'omzet' => $perVarian->pluck('omzet')->all(),
                'jumlah' => $perVarian->pluck('pcs')->all(),
                'jumlahLabel' => 'Pcs terjual',
                'total' => (int) $perVarian->sum('omzet'),
            ],
        ]);
    }

    /**
     * Bentuk data satu tampilan grafik berbasis waktu (batang omzet + garis jumlah pesanan lunas).
     *
     * @param  Collection<int, array{label: string, omzet: int, pesanan: int}>  $baris
     * @return array{judul: string, labels: array<int, string>, omzet: array<int, int>, jumlah: array<int, int>, jumlahLabel: string, total: int}
     */
    private function deret($baris, string $judul): array
    {
        return [
            'judul' => $judul,
            'labels' => $baris->pluck('label')->all(),
            'omzet' => $baris->pluck('omzet')->all(),
            'jumlah' => $baris->pluck('pesanan')->all(),
            'jumlahLabel' => 'Pesanan lunas',
            'total' => (int) $baris->sum('omzet'),
        ];
    }
}
