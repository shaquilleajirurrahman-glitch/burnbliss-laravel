<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Customer;
use App\Support\Rupiah;

/**
 * Aturan kupon (satu tempat agar keranjang, checkout, dan Kupon Saya sama persis):
 *  - hanya untuk pelanggan yang sudah login;
 *  - diskon dihitung dari item non-paket saja, dan min. belanja juga dari item non-paket;
 *  - satu kupon per pesanan, tiap kupon hanya sekali per pelanggan;
 *  - batas pemakaian 0 = tanpa batas. Pesanan yang dibatalkan tidak dihitung sebagai terpakai.
 */
class CouponService
{
    public function cari(string $kode): ?Coupon
    {
        $kode = mb_strtoupper(trim($kode));

        return $kode === '' ? null : Coupon::denganTerpakai()->where('kode', $kode)->first();
    }

    /**
     * Pesan kesalahan untuk pelanggan, atau null jika kupon boleh dipakai.
     */
    public function pesanKesalahan(?Coupon $kupon, ?Customer $pelanggan, int $dasarNonPaket): ?string
    {
        if (! $pelanggan) {
            return 'Masuk dulu untuk memakai kupon.';
        }

        if (! $kupon || ! $kupon->aktif || $kupon->kedaluwarsa()) {
            return 'Kode kupon tidak valid atau sudah kedaluwarsa.';
        }

        if ($this->sudahDipakai($kupon, $pelanggan)) {
            return 'Kupon ini sudah pernah kamu pakai.';
        }

        if ($kupon->habis()) {
            return 'Kuota kupon ini sudah habis.';
        }

        if ($dasarNonPaket < $kupon->min_belanja) {
            return 'Belanja produk non-paket minimal '.Rupiah::format($kupon->min_belanja).' untuk memakai kupon ini.';
        }

        return null;
    }

    public function sudahDipakai(Coupon $kupon, Customer $pelanggan): bool
    {
        return $kupon->orders()
            ->where('customer_id', $pelanggan->id)
            ->where('status', '!=', OrderStatus::Dibatalkan)
            ->exists();
    }

    /**
     * Status kupon untuk halaman Kupon Saya: tersedia | dipakai | kedaluwarsa | habis.
     */
    public function statusUntuk(Coupon $kupon, Customer $pelanggan): string
    {
        return match (true) {
            $this->sudahDipakai($kupon, $pelanggan) => 'dipakai',
            $kupon->kedaluwarsa() || ! $kupon->aktif => 'kedaluwarsa',
            $kupon->habis() => 'habis',
            default => 'tersedia',
        };
    }
}
