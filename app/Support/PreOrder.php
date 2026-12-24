<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Aturan tanggal ambil/kirim pre-order (lihat config/burnbliss.php).
 */
final class PreOrder
{
    public static function tanggalMin(): CarbonImmutable
    {
        return CarbonImmutable::today()->addDays(config('burnbliss.preorder.min_hari'));
    }

    /**
     * Tanggal pertama yang bisa dipesan: H+min_hari, dilompati jika jatuh pada hari libur toko.
     */
    public static function tanggalPertama(): CarbonImmutable
    {
        $tanggal = self::tanggalMin();

        while (self::hariLibur($tanggal)) {
            $tanggal = $tanggal->addDay();
        }

        return $tanggal;
    }

    public static function tanggalMaks(): CarbonImmutable
    {
        return CarbonImmutable::today()->addDays(config('burnbliss.preorder.maks_hari'));
    }

    public static function hariLibur(CarbonImmutable|string $tanggal): bool
    {
        $tanggal = is_string($tanggal) ? CarbonImmutable::parse($tanggal) : $tanggal;

        return in_array($tanggal->dayOfWeek, config('burnbliss.preorder.hari_libur'), true);
    }

    /**
     * "2026-10-21" -> "Rabu, 21 Oktober 2026".
     */
    public static function format(CarbonImmutable|string $tanggal): string
    {
        $tanggal = is_string($tanggal) ? CarbonImmutable::parse($tanggal) : $tanggal;

        return $tanggal->locale('id')->translatedFormat('l, j F Y');
    }
}
