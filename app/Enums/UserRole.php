<?php

namespace App\Enums;

/**
 * Role user internal yang bisa login. Pelanggan bukan user internal: mereka memesan sebagai tamu (guest) atau memakai
 * akun pelanggan opsional (model Customer, guard `customer`), terpisah dari role di sini.
 *
 * Pembagian wewenang (tidak lagi satu hierarki "atasan boleh semuanya"):
 *  - Admin       : HANYA mengelola akun pengguna. Tidak boleh melihat pesanan, laporan, atau omzet.
 *  - Koordinator : pemilik data penjualan: pesanan, verifikasi pembayaran, laporan/omzet, produk, kuota.
 *                  Juga boleh melakukan semua tugas Staf.
 *  - Staf        : antrean produksi: ubah status produksi & terima pembayaran tunai.
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Koordinator = 'koordinator';
    case Staf = 'staf';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrator',
            self::Koordinator => 'Koordinator Produksi',
            self::Staf => 'Staf/Kasir',
        };
    }

    /**
     * Ringkasan hak akses per role (ditampilkan di halaman kelola pengguna).
     */
    public function deskripsi(): string
    {
        return match ($this) {
            self::Admin => 'Mengelola akun internal. Tidak menangani pesanan atau laporan penjualan.',
            self::Koordinator => 'Memverifikasi pembayaran serta mengelola pesanan, produk, kuota, dan laporan.',
            self::Staf => 'Menangani antrean produksi dan pengambilan pesanan.',
        };
    }

    /**
     * Urutan tampil (makin besar makin atas). Hanya untuk pengurutan & badge, bukan hak akses.
     */
    public function level(): int
    {
        return match ($this) {
            self::Admin => 3,
            self::Koordinator => 2,
            self::Staf => 1,
        };
    }

    /**
     * Boleh masuk ke area operasional pesanan (Koordinator & Staf). Admin tidak.
     */
    public function bolehOperasional(): bool
    {
        return $this !== self::Admin;
    }

    /**
     * Nama route halaman utama setelah login.
     */
    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Koordinator => 'internal.dashboard',
            self::Staf => 'staf.dashboard',
        };
    }
}
