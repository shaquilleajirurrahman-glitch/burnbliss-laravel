<?php

namespace App\Services;

use App\Models\Package;
use App\Support\Rupiah;

/**
 * Satu baris paket bundling di keranjang. Harga dibaca dari database; paket tidak punya stok.
 */
final readonly class CartPackageLine
{
    public function __construct(
        public Package $paket,
        public int $jumlah,
    ) {}

    public function hargaSatuan(): int
    {
        return $this->paket->harga;
    }

    public function subtotal(): int
    {
        return $this->hargaSatuan() * $this->jumlah;
    }

    /**
     * Bentuk JSON untuk response AJAX (kunci sama dengan CartLine::toArray agar cart.js bisa memakai keduanya).
     *
     * @return array<string, int|string|bool>
     */
    public function toArray(): array
    {
        return [
            'paket_id' => $this->paket->id,
            'nama' => $this->paket->nama,
            'jumlah' => $this->jumlah,
            'stok' => CartService::MAKS_PER_ITEM,
            'harga_satuan' => $this->hargaSatuan(),
            'subtotal' => $this->subtotal(),
            'subtotal_formatted' => Rupiah::format($this->subtotal()),
        ];
    }
}
