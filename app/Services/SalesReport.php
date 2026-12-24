<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Package;
use App\Models\ProductVariant;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Data penjualan untuk dashboard, laporan, dan ekspor CSV.
 * Semua memakai definisi yang sama: Order::lunas() pada tanggal pesanan dibuat.
 */
class SalesReport
{
    /**
     * Baris laporan = item pesanan lunas dalam rentang tanggal, urut tanggal pesanan.
     *
     * @return Collection<int, OrderItem>
     */
    public function rows(CarbonInterface $dari, CarbonInterface $sampai, ?int $variantId = null): Collection
    {
        return OrderItem::query()
            ->with(['order', 'productVariant', 'package'])
            ->whereHas('order', fn (Builder $order) => $order->lunas()->dibuatAntara($dari, $sampai))
            ->when($variantId, fn (Builder $query) => $query->where('product_variant_id', $variantId))
            ->orderBy(Order::select('created_at')->whereColumn('orders.id', 'order_items.order_id'))
            ->orderBy('order_id')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, OrderItem>  $rows
     * @return array{jumlah_pesanan: int, total_pcs: int, total_pendapatan: int}
     */
    public function summary(Collection $rows, bool $kurangiDiskon = true): array
    {
        return [
            'jumlah_pesanan' => $rows->pluck('order_id')->unique()->count(),
            'total_pcs' => (int) $rows->sum('jumlah'),
            // Sama dengan omzet dashboard: uang yang benar-benar dibayar (setelah diskon kupon).
            'total_pendapatan' => (int) $rows->sum('subtotal') - ($kurangiDiskon ? $this->diskon($rows) : 0),
        ];
    }

    /**
     * Total potongan kupon dari pesanan-pesanan pada baris laporan (tiap pesanan dihitung sekali).
     *
     * @param  Collection<int, OrderItem>  $rows
     */
    public function diskon(Collection $rows): int
    {
        return (int) $rows->pluck('order')->unique('id')->sum('diskon');
    }

    /**
     * Omzet = total tagihan pesanan lunas dalam rentang tanggal.
     */
    public function omzet(CarbonInterface $dari, CarbonInterface $sampai): int
    {
        return (int) Order::query()->lunas()->dibuatAntara($dari, $sampai)->sum('total_harga');
    }

    /**
     * Omzet & jumlah pesanan lunas per periode untuk grafik dashboard.
     *
     * $unit: 'minggu' (Senin–Minggu), 'bulan', atau 'tahun'. Periode terakhir adalah yang memuat $akhir,
     * dihitung mundur sebanyak $jumlah periode. Periode tanpa penjualan tetap ada (nilai 0) agar sumbu tidak bolong.
     *
     * @return Collection<int, array{mulai: string, label: string, omzet: int, pesanan: int}>
     */
    public function penjualanPerPeriode(CarbonInterface $akhir, string $unit, int $jumlah): Collection
    {
        $akhir = CarbonImmutable::instance($akhir);

        $awalPeriode = fn (CarbonImmutable $t): CarbonImmutable => match ($unit) {
            'minggu' => $t->startOfWeek(),
            'bulan' => $t->startOfMonth(),
            'tahun' => $t->startOfYear(),
        };
        $akhirPeriode = fn (CarbonImmutable $t): CarbonImmutable => match ($unit) {
            'minggu' => $t->endOfWeek(),
            'bulan' => $t->endOfMonth(),
            'tahun' => $t->endOfYear(),
        };
        $geser = fn (CarbonImmutable $t, int $n): CarbonImmutable => match ($unit) {
            'minggu' => $t->addWeeks($n),
            'bulan' => $t->addMonthsNoOverflow($n),
            'tahun' => $t->addYearsNoOverflow($n),
        };

        $mulai = $geser($awalPeriode($akhir), -($jumlah - 1));

        $perPeriode = Order::query()
            ->lunas()
            ->dibuatAntara($mulai, $akhirPeriode($akhir))
            ->get(['id', 'total_harga', 'created_at'])
            ->groupBy(fn (Order $order) => $awalPeriode(CarbonImmutable::instance($order->created_at))->toDateString());

        return collect(range(0, $jumlah - 1))->map(function (int $i) use ($mulai, $geser, $akhirPeriode, $perPeriode, $unit) {
            $awal = $geser($mulai, $i);
            $pesanan = $perPeriode->get($awal->toDateString(), collect());

            return [
                'mulai' => $awal->toDateString(),
                'label' => match ($unit) {
                    'minggu' => $this->labelMinggu($awal, $akhirPeriode($awal)),
                    'bulan' => $awal->locale('id')->translatedFormat('M Y'),
                    'tahun' => $awal->format('Y'),
                },
                'omzet' => (int) $pesanan->sum('total_harga'),
                'pesanan' => $pesanan->count(),
            ];
        });
    }

    /**
     * Omzet & pcs terjual per varian (Original, Oreo, Matcha, Brownie, ...) pada rentang tanggal.
     * Semua varian aktif selalu tampil (0 jika belum laku); varian yang sudah dihapus hanya tampil
     * bila pernah terjual pada rentang tersebut.
     *
     * @return Collection<int, array{id: int|string, nama: string, omzet: int, pcs: int}>
     */
    public function penjualanPerVarian(CarbonInterface $dari, CarbonInterface $sampai): Collection
    {
        $rows = $this->rows($dari, $sampai);
        $perVarian = $rows->whereNotNull('product_variant_id')->groupBy('product_variant_id');
        $perPaket = $rows->whereNotNull('package_id')->groupBy('package_id');

        $paket = Package::withTrashed()->orderBy('id')->get()
            ->map(fn (Package $p) => [
                'id' => 'paket-'.$p->id,
                'nama' => 'Paket: '.$p->nama,
                'omzet' => (int) $perPaket->get($p->id, collect())->sum('subtotal'),
                'pcs' => (int) $perPaket->get($p->id, collect())->sum('jumlah'),
                'dihapus' => $p->trashed() || ! $p->aktif,
            ])
            ->reject(fn (array $baris) => $baris['dihapus'] && $baris['pcs'] === 0)
            ->map(fn (array $baris) => collect($baris)->except('dihapus')->all());

        return ProductVariant::withTrashed()->orderBy('id')->get()
            ->map(fn (ProductVariant $varian) => [
                'id' => $varian->id,
                'nama' => $varian->nama_varian,
                'omzet' => (int) $perVarian->get($varian->id, collect())->sum('subtotal'),
                'pcs' => (int) $perVarian->get($varian->id, collect())->sum('jumlah'),
                'dihapus' => $varian->trashed(),
            ])
            ->reject(fn (array $baris) => $baris['dihapus'] && $baris['pcs'] === 0)
            ->map(fn (array $baris) => collect($baris)->except('dihapus')->all())
            ->concat($paket)
            ->values();
    }

    private function labelMinggu(CarbonImmutable $awal, CarbonImmutable $akhir): string
    {
        $awal = $awal->locale('id');
        $akhir = $akhir->locale('id');

        return $awal->month === $akhir->month
            ? $awal->translatedFormat('j').'–'.$akhir->translatedFormat('j M')
            : $awal->translatedFormat('j M').'–'.$akhir->translatedFormat('j M');
    }
}
