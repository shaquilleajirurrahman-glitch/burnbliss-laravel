<?php

namespace App\Console\Commands;

use App\Services\OrderWorkflow;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('pesanan:batalkan-kedaluwarsa {--jam= : Batas jam (default dari config burnbliss.batas_bukti_jam)}')]
#[Description('Batalkan pesanan transfer/QRIS yang bukti pembayarannya belum diunggah dalam batas waktu (default 24 jam)')]
class BatalkanPesananKedaluwarsa extends Command
{
    public function handle(OrderWorkflow $workflow): int
    {
        $jam = $this->option('jam') !== null ? max(1, (int) $this->option('jam')) : null;

        $jumlah = $workflow->batalkanKedaluwarsa($jam);

        $this->info("{$jumlah} pesanan kedaluwarsa dibatalkan.");

        return self::SUCCESS;
    }
}
