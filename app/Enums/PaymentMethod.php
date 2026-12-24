<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Transfer = 'transfer';
    case Qris = 'qris';
    case Cash = 'cash';

    public function label(): string
    {
        return match ($this) {
            self::Transfer => 'Transfer Bank',
            self::Qris => 'QRIS',
            self::Cash => 'Tunai',
        };
    }

    /**
     * Keterangan singkat untuk pilihan di form checkout.
     */
    public function deskripsi(): string
    {
        return match ($this) {
            self::Transfer => 'Transfer ke rekening Burn & Bliss, lalu unggah bukti',
            self::Qris => 'Bayar dengan QRIS, lalu unggah bukti',
            self::Cash => 'Bayar tunai saat mengambil pesanan di toko',
        };
    }

    /**
     * Transfer & QRIS dibayar di muka dan butuh bukti; tunai dibayar saat serah terima.
     */
    public function butuhBukti(): bool
    {
        return $this !== self::Cash;
    }
}
