<?php

namespace App\Enums;

use App\Support\Rupiah;

enum CouponType: string
{
    case Persen = 'persen';
    case Nominal = 'nominal';

    public function label(): string
    {
        return match ($this) {
            self::Persen => 'Persen (%)',
            self::Nominal => 'Nominal (Rp)',
        };
    }

    /**
     * Teks diskon untuk pelanggan, mis. "Diskon 10%" atau "Potongan Rp 15.000".
     */
    public function teks(int $nilai): string
    {
        return match ($this) {
            self::Persen => "Diskon {$nilai}%",
            self::Nominal => 'Potongan '.Rupiah::format($nilai),
        };
    }
}
