<?php

namespace App\Services;

use App\Models\DailyQuota;
use App\Models\Package;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;

/**
 * Ketersediaan paket bundling. Paket tidak punya stok/kuota sendiri; ia "habis" pada suatu tanggal
 * bila salah satu varian penentunya habis (stok 0 atau kuota harian penuh). Paket tanpa varian
 * penentu selalu tersedia.
 */
class PackageAvailability
{
    /**
     * Nama varian penentu yang habis pada tanggal itu (kosong = paket tersedia).
     *
     * @param  array<int, int>  $dipesan  pcs per id varian yang sudah ada di pesanan yang sama
     *                                    (mis. keranjang), supaya tidak dihitung dua kali
     * @return Collection<int, string>
     */
    public function varianHabis(Package $paket, string $tanggal, array $dipesan = []): Collection
    {
        $varian = $paket->variants()->with('product')->get();

        if ($varian->isEmpty()) {
            return collect();
        }

        $kuota = DailyQuota::where('tanggal', $tanggal)
            ->whereIn('product_variant_id', $varian->modelKeys())
            ->get()
            ->keyBy('product_variant_id');

        return $varian
            ->filter(fn (ProductVariant $v) => $this->sisa($v, $kuota->get($v->id)) - ($dipesan[$v->id] ?? 0) <= 0)
            ->map(fn (ProductVariant $v) => $v->product->nama.' '.$v->nama_varian)
            ->values();
    }

    public function habis(Package $paket, string $tanggal): bool
    {
        return $this->varianHabis($paket, $tanggal)->isNotEmpty();
    }

    /**
     * Id paket yang habis pada tanggal itu, untuk menandai kartu di halaman Promo.
     *
     * @param  Collection<int, Package>  $pakets
     * @return list<int>
     */
    public function idHabis(Collection $pakets, string $tanggal): array
    {
        return $pakets->filter(fn (Package $p) => $this->habis($p, $tanggal))->pluck('id')->all();
    }

    private function sisa(ProductVariant $varian, ?DailyQuota $kuota): int
    {
        $sisaKuota = $kuota ? $kuota->sisa() : $varian->kuota_harian;

        return max(0, min($varian->stok, $sisaKuota));
    }
}
