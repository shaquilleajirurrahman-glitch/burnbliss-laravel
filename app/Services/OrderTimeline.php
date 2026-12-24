<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ShippingMethod;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Support\PreOrder;
use App\Support\Rupiah;
use Carbon\CarbonInterface;

/**
 * Data publik untuk halaman Lacak Pesanan: ringkasan pesanan + timeline status.
 * Sengaja TIDAK memuat nama petugas, nomor HP lengkap, atau catatan internal.
 */
class OrderTimeline
{
    /**
     * @return array{order: array<string, mixed>, timeline: list<array<string, mixed>>}
     */
    public function toArray(Order $order): array
    {
        $order->loadMissing(['items.productVariant.product', 'items.package', 'statusLogs', 'latestPayment']);
        $payment = $order->latestPayment;
        $ditolak = $payment?->status === PaymentStatus::Ditolak && $order->status === OrderStatus::MenungguPembayaran;

        return [
            'order' => [
                'kode' => $order->kode_pesanan,
                'dibuat' => $this->waktu($order->created_at),
                'nama' => $order->nama_pelanggan,
                'nomor_hp' => $order->nomorHpTersamar(),
                'total_formatted' => Rupiah::format($order->total_harga),
                'subtotal_formatted' => Rupiah::format($order->subtotal()),
                'diskon' => $order->diskon,
                'diskon_formatted' => '- '.Rupiah::format($order->diskon),
                'kode_kupon' => $order->kode_kupon,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'status_label_pelanggan' => $this->statusPelanggan($order),
                'pengambilan' => ($order->metode_pengiriman === ShippingMethod::Diantar ? 'Diantar' : 'Ambil di toko').' · '.PreOrder::format($order->tanggal_ambil->toImmutable()),
                'metode_pembayaran' => $order->metode_pembayaran->label(),
                'status_pembayaran' => $payment?->status->label(),
                'items' => $order->items->map(fn ($item) => [
                    'nama' => $item->nama_varian,
                    'produk' => $item->nama_produk,
                    'foto' => $item->gambar_url,
                    'jumlah' => $item->jumlah,
                    'subtotal_formatted' => Rupiah::format($item->subtotal),
                ])->values()->all(),
                // Satu-satunya catatan yang ditampilkan ke pelanggan: alasan bukti bayar ditolak.
                'catatan_penolakan' => $ditolak ? ($payment->catatan ?: 'Bukti pembayaran tidak sesuai.') : null,
                'pembayaran_url' => $order->metode_pembayaran->butuhBukti() && $order->status->menerimaBuktiBayar()
                    ? route('checkout.pembayaran', $order)
                    : null,
            ],
            'timeline' => $this->langkah($order),
        ];
    }

    /**
     * Langkah timeline untuk pelanggan (nama langkah mengikuti desain), dengan state: done | current | upcoming | cancelled.
     * "Dikonfirmasi" tidak ditampilkan terpisah: bagi pelanggan pesanan yang sudah dikonfirmasi berarti "Sedang disiapkan".
     *
     * @return list<array{status: string, label: string, keterangan: string, state: string, waktu: ?string}>
     */
    private function langkah(Order $order): array
    {
        // Tunai tidak melewati tahap pembayaran/verifikasi (langsung dikonfirmasi).
        $alur = $order->metode_pembayaran->butuhBukti()
            ? [OrderStatus::MenungguPembayaran, OrderStatus::MenungguVerifikasi, OrderStatus::Diproses, OrderStatus::Siap, OrderStatus::Selesai]
            : [OrderStatus::Diproses, OrderStatus::Siap, OrderStatus::Selesai];

        $logs = $order->statusLogs;
        $dibatalkan = $order->status === OrderStatus::Dibatalkan;
        $normal = fn (?OrderStatus $status) => $status === OrderStatus::Dikonfirmasi ? OrderStatus::Diproses : $status;

        // Posisi terakhir yang dicapai dalam alur (untuk pesanan dibatalkan: status sebelum batal).
        $posisiStatus = $dibatalkan
            ? $logs->where('status_baru', OrderStatus::Dibatalkan)->last()?->status_lama
            : $order->status;
        $indeksSaatIni = array_search($normal($posisiStatus), $alur, true);
        $indeksSaatIni = $indeksSaatIni === false ? -1 : $indeksSaatIni;

        // Langkah pertama selalu "Pesanan dibuat" dan sudah selesai begitu pesanan ada.
        $langkah = [[
            'status' => 'dibuat',
            'label' => 'Pesanan dibuat',
            'keterangan' => 'Pesanan Anda sudah kami terima.',
            'state' => 'done',
            'waktu' => $this->waktu($order->created_at),
        ]];

        foreach ($alur as $i => $status) {
            if ($dibatalkan && $i > $indeksSaatIni) {
                break; // langkah setelah pembatalan tidak relevan
            }

            $state = match (true) {
                $i < $indeksSaatIni => 'done',
                $i === $indeksSaatIni && ($dibatalkan || $status === OrderStatus::Selesai) => 'done',
                $i === $indeksSaatIni => 'current',
                default => 'upcoming',
            };

            $log = $logs->whereIn('status_baru', $status === OrderStatus::Diproses ? [OrderStatus::Diproses, OrderStatus::Dikonfirmasi] : [$status])->last();
            $langkah[] = $this->item($status, $state, $log, $order);
        }

        if ($dibatalkan) {
            $langkah[] = $this->item(OrderStatus::Dibatalkan, 'cancelled', $logs->where('status_baru', OrderStatus::Dibatalkan)->last(), $order);
        }

        return $langkah;
    }

    /**
     * @return array{status: string, label: string, keterangan: string, state: string, waktu: ?string}
     */
    private function item(OrderStatus $status, string $state, ?OrderStatusLog $log, Order $order): array
    {
        return [
            'status' => $status->value,
            'label' => $this->label($status, $order),
            'keterangan' => $log?->dibatalkanSistem()
                ? 'Dibatalkan otomatis karena bukti pembayaran belum diunggah dalam '.config('burnbliss.batas_bukti_jam').' jam.'
                : $this->keterangan($status, $order),
            'state' => $state,
            'waktu' => $state === 'upcoming' ? null : $this->waktu($log?->created_at),
        ];
    }

    /**
     * Nama langkah yang dilihat pelanggan (berbeda dari label internal OrderStatus).
     */
    private function label(OrderStatus $status, Order $order): string
    {
        return match ($status) {
            OrderStatus::MenungguPembayaran => 'Menunggu bukti pembayaran',
            OrderStatus::MenungguVerifikasi => 'Menunggu verifikasi',
            OrderStatus::Dikonfirmasi, OrderStatus::Diproses => 'Sedang disiapkan',
            OrderStatus::Siap => $order->metode_pengiriman === ShippingMethod::Diantar ? 'Siap diantar' : 'Siap diambil',
            OrderStatus::Selesai => 'Selesai',
            OrderStatus::Dibatalkan => 'Dibatalkan',
        };
    }

    private function keterangan(OrderStatus $status, Order $order): string
    {
        $diantar = $order->metode_pengiriman === ShippingMethod::Diantar;

        return match ($status) {
            OrderStatus::MenungguPembayaran => 'Selesaikan pembayaran lalu unggah bukti transfer/QRIS.',
            OrderStatus::MenungguVerifikasi => 'Tim kami sedang memeriksa pembayaran Anda.',
            OrderStatus::Dikonfirmasi => 'Pesanan dikonfirmasi dan masuk antrean produksi.',
            OrderStatus::Diproses => 'Pesanan Anda sedang disiapkan.',
            OrderStatus::Siap => $diantar ? 'Pesanan siap dan segera diantar.' : 'Pesanan siap diambil di toko.',
            OrderStatus::Selesai => 'Pesanan telah diterima. Terima kasih!',
            OrderStatus::Dibatalkan => 'Pesanan dibatalkan.',
        };
    }

    /**
     * Status satu baris untuk pelanggan (sama dengan langkah timeline yang sedang aktif).
     */
    private function statusPelanggan(Order $order): string
    {
        if ($order->status === OrderStatus::MenungguVerifikasi) {
            return 'Menunggu verifikasi koordinator';
        }
        if (! $order->metode_pembayaran->butuhBukti() && $order->status === OrderStatus::Dikonfirmasi) {
            return 'Menunggu pembayaran tunai';
        }

        return $this->label($order->status, $order);
    }

    private function waktu(?CarbonInterface $waktu): ?string
    {
        return $waktu?->locale('id')->translatedFormat('j M Y, H.i');
    }
}
