<?php

namespace App\Services;

use App\Models\Coupon;
use App\Support\Rupiah;

/**
 * Ringkasan harga keranjang: subtotal (semua item), diskon kupon, dan total yang dibayar.
 */
final readonly class CartSummary
{
    public function __construct(
        public int $subtotal,
        public int $diskon,
        public ?Coupon $kupon = null,
    ) {}

    public function total(): int
    {
        return $this->subtotal - $this->diskon;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'subtotal' => $this->subtotal,
            'subtotal_formatted' => Rupiah::format($this->subtotal),
            'diskon' => $this->diskon,
            'diskon_formatted' => '- '.Rupiah::format($this->diskon),
            'kupon' => $this->kupon?->kode,
            'total' => $this->total(),
            'total_formatted' => Rupiah::format($this->total()),
        ];
    }
}
