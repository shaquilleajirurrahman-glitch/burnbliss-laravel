<?php

namespace App\Http\Middleware;

use App\Services\OrderWorkflow;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembatalan otomatis tanpa cron/scheduler: setiap request web memicu pengecekan pesanan transfer/QRIS
 * yang buktinya belum diunggah lewat batas waktu (config burnbliss.batas_bukti_jam, default 24 jam).
 * Dibatasi sekali per menit lewat cache agar tidak membebani tiap request. Pengecekan yang gagal
 * hanya dicatat di log dan tidak pernah mengganggu halaman.
 *
 * Bisa dimatikan dengan BB_BATAL_OTOMATIS_SAAT_REQUEST=false. Perintah manualnya tetap ada:
 * php artisan pesanan:batalkan-kedaluwarsa
 */
class BatalkanPesananKedaluwarsa
{
    public function __construct(private OrderWorkflow $workflow) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (config('burnbliss.batal_otomatis_saat_request') && Cache::add('bb.cek-pesanan-kedaluwarsa', true, 60)) {
            try {
                $this->workflow->batalkanKedaluwarsa();
            } catch (\Throwable $e) {
                Log::warning('Pembatalan otomatis pesanan gagal', ['error' => $e->getMessage()]);
            }
        }

        return $next($request);
    }
}
