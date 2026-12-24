<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\DailyQuota;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Perubahan status pesanan oleh tim internal: verifikasi pembayaran, alur produksi,
 * dan pelunasan tunai. Setiap aksi mengunci baris pesanan (lockForUpdate) agar dua
 * petugas yang menekan tombol bersamaan tidak menghasilkan perubahan ganda.
 */
class OrderWorkflow
{
    /**
     * Terima/tolak bukti transfer/QRIS.
     *  - Terima: pembayaran Diterima, pesanan -> Dikonfirmasi (masuk antrean produksi).
     *  - Tolak : pembayaran Ditolak, pesanan -> Menunggu Pembayaran (pelanggan bisa unggah ulang).
     *
     * @throws ValidationException jika pesanan tidak sedang menunggu verifikasi
     */
    public function verifyPayment(Order $order, User $petugas, bool $terima, ?string $catatan = null): Order
    {
        return DB::transaction(function () use ($order, $petugas, $terima, $catatan) {
            $order = $this->lock($order);

            $payment = $order->payments()
                ->where('status', PaymentStatus::MenungguVerifikasi)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($order->status !== OrderStatus::MenungguVerifikasi || ! $payment) {
                throw ValidationException::withMessages([
                    'status' => "Pesanan {$order->kode_pesanan} tidak sedang menunggu verifikasi (status: {$order->status->label()}).",
                ]);
            }

            $payment->update([
                'status' => $terima ? PaymentStatus::Diterima : PaymentStatus::Ditolak,
                'diverifikasi_oleh' => $petugas->id,
                'diverifikasi_pada' => now(),
                'catatan' => $catatan,
            ]);

            $this->transition(
                $order,
                $terima ? OrderStatus::Dikonfirmasi : OrderStatus::MenungguPembayaran,
                $petugas,
                $terima
                    ? "Pembayaran {$payment->metode->label()} diverifikasi dan diterima."
                    : 'Bukti pembayaran ditolak'.($catatan ? ": {$catatan}" : '.').' Menunggu pelanggan mengunggah ulang.',
            );

            return $order;
        });
    }

    /**
     * Majukan status produksi satu langkah: Dikonfirmasi -> Diproses -> Siap -> Selesai.
     *
     * @throws ValidationException jika target bukan langkah berikutnya (loncat/mundur)
     */
    public function advanceProduction(Order $order, OrderStatus $target, User $petugas): Order
    {
        return DB::transaction(function () use ($order, $target, $petugas) {
            $order = $this->lock($order);

            if ($order->status->nextProduction() !== $target) {
                throw ValidationException::withMessages([
                    'status' => "Status {$order->kode_pesanan} tidak bisa diubah dari \"{$order->status->label()}\" ke \"{$target->label()}\". "
                        .'Urutan produksi: Dikonfirmasi → Diproses → Siap → Selesai (tidak boleh loncat atau mundur).',
                ]);
            }

            $this->transition($order, $target, $petugas, "Status produksi diperbarui menjadi {$target->label()}.");

            return $order;
        });
    }

    /**
     * Tandai pembayaran tunai sudah diterima (saat pesanan Siap atau Selesai diserahkan).
     *
     * @throws ValidationException jika bukan pesanan tunai, belum siap, atau sudah lunas
     */
    public function markCashPaid(Order $order, User $petugas): Order
    {
        return DB::transaction(function () use ($order, $petugas) {
            $order = $this->lock($order);

            if ($order->metode_pembayaran !== PaymentMethod::Cash) {
                throw ValidationException::withMessages(['status' => "Pesanan {$order->kode_pesanan} bukan pesanan tunai."]);
            }

            if (! in_array($order->status, [OrderStatus::Siap, OrderStatus::Selesai], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Pembayaran tunai baru bisa ditandai lunas saat pesanan Siap Diambil/Dikirim atau Selesai.',
                ]);
            }

            $payment = $order->payments()
                ->where('metode', PaymentMethod::Cash)
                ->where('status', PaymentStatus::MenungguPembayaran)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                throw ValidationException::withMessages(['status' => "Pembayaran tunai {$order->kode_pesanan} sudah ditandai lunas."]);
            }

            $payment->update([
                'status' => PaymentStatus::Diterima,
                'diverifikasi_oleh' => $petugas->id,
                'diverifikasi_pada' => now(),
                'catatan' => 'Uang tunai '.Rupiah::format($payment->jumlah).' diterima.',
            ]);

            return $order;
        });
    }

    /**
     * Batalkan pesanan yang belum dibayar (status Menunggu Pembayaran): status -> Dibatalkan, stok varian
     * dan kuota produksi tanggal ambil dikembalikan. Kupon otomatis tidak lagi terhitung terpakai.
     * $petugas = null untuk pembatalan otomatis oleh sistem.
     *
     * @throws ValidationException jika pesanan sudah lewat tahap menunggu pembayaran
     */
    public function cancel(Order $order, ?User $petugas, string $keterangan): Order
    {
        return DB::transaction(function () use ($order, $petugas, $keterangan) {
            $order = $this->lock($order);

            if ($order->status !== OrderStatus::MenungguPembayaran) {
                throw ValidationException::withMessages([
                    'status' => "Pesanan {$order->kode_pesanan} berstatus \"{$order->status->label()}\"; hanya pesanan yang menunggu pembayaran yang bisa dibatalkan.",
                ]);
            }

            $this->kembalikanStokDanKuota($order);
            $this->transition($order, OrderStatus::Dibatalkan, $petugas, $keterangan);

            return $order;
        });
    }

    /**
     * Batalkan otomatis pesanan transfer/QRIS yang masih Menunggu Pembayaran lebih dari $jam jam sejak status
     * itu terakhir berubah (pesanan baru, atau bukti ditolak dan belum diunggah ulang). Tunai dikecualikan:
     * dibayar saat serah terima dan memang tidak mengunggah bukti.
     *
     * @return int jumlah pesanan yang dibatalkan
     */
    public function batalkanKedaluwarsa(?int $jam = null): int
    {
        $jam ??= (int) config('burnbliss.batas_bukti_jam');
        $batas = now()->subHours($jam);
        $dibatalkan = 0;

        $metodeButuhBukti = array_values(array_filter(PaymentMethod::cases(), fn (PaymentMethod $m) => $m->butuhBukti()));

        Order::query()
            ->where('status', OrderStatus::MenungguPembayaran)
            ->whereIn('metode_pembayaran', $metodeButuhBukti)
            ->where('updated_at', '<=', $batas)
            ->orderBy('id')
            ->each(function (Order $order) use ($jam, $batas, &$dibatalkan) {
                // cancel() mengunci ulang baris; cek lagi di sini agar pesanan yang baru saja berubah dilewati.
                $segar = Order::find($order->id);
                if (! $segar || $segar->status !== OrderStatus::MenungguPembayaran || $segar->updated_at > $batas) {
                    return;
                }

                $this->cancel($segar, null, "Dibatalkan otomatis: bukti pembayaran belum diunggah dalam {$jam} jam.");
                $dibatalkan++;
            });

        return $dibatalkan;
    }

    /**
     * Kebalikan dari pengurangan di CheckoutService: stok varian dan kuota_terpakai per varian untuk tanggal ambil.
     * Item paket tidak punya stok/kuota. Varian yang sudah di-soft-delete tetap dipulihkan.
     */
    private function kembalikanStokDanKuota(Order $order): void
    {
        $perVarian = $order->items()->whereNotNull('product_variant_id')->whereNull('package_id')
            ->get()
            ->groupBy('product_variant_id')
            ->map(fn ($item) => (int) $item->sum('jumlah'))
            ->sortKeys();

        foreach ($perVarian as $variantId => $jumlah) {
            ProductVariant::withTrashed()->whereKey($variantId)->lockForUpdate()->first()?->increment('stok', $jumlah);

            $kuota = DailyQuota::where('tanggal', $order->tanggal_ambil->toDateString())
                ->where('product_variant_id', $variantId)
                ->lockForUpdate()
                ->first();

            $kuota?->update(['kuota_terpakai' => max(0, $kuota->kuota_terpakai - $jumlah)]);
        }
    }

    private function lock(Order $order): Order
    {
        return Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
    }

    private function transition(Order $order, OrderStatus $tujuan, ?User $petugas, string $keterangan): void
    {
        // Pengaman terakhir: semua perubahan tetap harus sesuai OrderStatus::nextAllowed().
        if (! $order->status->canTransitionTo($tujuan)) {
            throw ValidationException::withMessages([
                'status' => "Perubahan status dari \"{$order->status->label()}\" ke \"{$tujuan->label()}\" tidak diizinkan.",
            ]);
        }

        $statusLama = $order->status;
        $order->update(['status' => $tujuan]);

        $order->statusLogs()->create([
            'status_lama' => $statusLama,
            'status_baru' => $tujuan,
            'keterangan' => $keterangan,
            'created_by' => $petugas?->id,
        ]);
    }
}
