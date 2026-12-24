<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ShippingMethod;
use App\Models\Coupon;
use App\Models\DailyQuota;
use App\Models\Order;
use App\Models\Package;
use App\Models\Payment;
use App\Models\ProductVariant;
use App\Support\PreOrder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Checkout tamu: membuat pesanan dari keranjang session dan menerima bukti pembayaran.
 */
class CheckoutService
{
    /** Huruf/angka tanpa yang mirip (0/O, 1/I/L) agar kode mudah dibaca & diketik. */
    private const ALFABET_KODE = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    private const PANJANG_KODE = 6;

    public function __construct(private CartService $cart, private CouponService $kupon, private PackageAvailability $ketersediaan) {}

    /**
     * Buat pesanan dari isi keranjang. Kuota harian per varian & stok dicek dan dikurangi dalam satu
     * transaksi dengan row lock, sehingga dua checkout bersamaan tidak bisa melebihi kapasitas.
     *
     * Status awal:
     *  - Transfer/QRIS -> Menunggu Pembayaran (pelanggan perlu mengunggah bukti).
     *  - Tunai -> langsung Dikonfirmasi agar masuk antrean produksi, karena uang baru diterima
     *    saat serah terima (setelah produksi). Pembayarannya dicatat terpisah di tabel payments
     *    dengan status Menunggu Pembayaran sampai staf menandainya lunas.
     *
     * @param  array{nama_pelanggan: string, nomor_hp: string, alamat?: ?string, metode_pengiriman: string, metode_pembayaran: string, tanggal_ambil: string}  $data
     *
     * @throws ValidationException jika keranjang kosong, kuota penuh, atau stok kurang
     */
    public function placeOrder(array $data): Order
    {
        $lines = $this->cart->lines();
        $paketLines = $this->cart->paketLines();

        if ($lines->isEmpty() && $paketLines->isEmpty()) {
            throw ValidationException::withMessages(['keranjang' => 'Keranjang Anda kosong.']);
        }

        $metode = ShippingMethod::from($data['metode_pengiriman']);
        $pembayaran = PaymentMethod::from($data['metode_pembayaran']);
        $tanggal = $data['tanggal_ambil'];

        // Kuota dihitung PER VARIAN: total pcs tiap varian di keranjang dibandingkan dengan kuota varian itu.
        // Diurutkan menurut id varian agar urutan penguncian baris selalu sama (mencegah deadlock).
        $perVarian = $lines
            ->groupBy(fn (CartLine $line) => $line->variant->id)
            ->map(fn ($kelompok) => (int) $kelompok->sum(fn (CartLine $line) => $line->jumlah))
            ->sortKeys();

        $order = DB::transaction(function () use ($data, $lines, $paketLines, $metode, $pembayaran, $tanggal, $perVarian) {
            $kuotaVarian = [];

            foreach ($perVarian as $variantId => $jumlah) {
                $varianKeranjang = $lines->first(fn (CartLine $line) => $line->variant->id === $variantId)->variant;
                $kuota = $this->lockKuota($tanggal, $variantId, $varianKeranjang->kuota_harian);

                if ($kuota->sisa() < $jumlah) {
                    $nama = $varianKeranjang->nama_varian;
                    $label = PreOrder::format($tanggal);

                    throw ValidationException::withMessages([
                        'tanggal_ambil' => $kuota->sisa() === 0
                            ? "Kuota {$nama} untuk {$label} sudah penuh. Pilih tanggal lain."
                            : "Kuota {$nama} untuk {$label} tinggal {$kuota->sisa()} pcs, sedangkan pesananmu {$jumlah} pcs. Pilih tanggal lain atau kurangi jumlah.",
                    ]);
                }

                $kuotaVarian[$variantId] = $kuota;
            }

            $variants = ProductVariant::with('product')
                ->whereIn('id', $lines->map(fn (CartLine $line) => $line->variant->id))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($lines as $line) {
                $variant = $variants->get($line->variant->id);

                if (! $variant || $variant->stok < $line->jumlah) {
                    throw ValidationException::withMessages([
                        'keranjang' => 'Stok '.$this->namaTampil($line->variant).' tidak cukup. Ubah keranjang, lalu coba lagi.',
                    ]);
                }
            }

            // Paket: harga dibaca ulang dari baris yang dikunci; tanpa stok & kuota sendiri. Paket yang baru dinonaktifkan ditolak.
            $pakets = Package::aktif()
                ->whereIn('id', $paketLines->map(fn (CartPackageLine $line) => $line->paket->id))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($paketLines as $line) {
                if (! $pakets->has($line->paket->id)) {
                    throw ValidationException::withMessages([
                        'keranjang' => "Paket {$line->paket->nama} sudah tidak dijual. Ubah keranjang, lalu coba lagi.",
                    ]);
                }
            }

            // Paket habis bila salah satu varian penentunya habis pada tanggal ambil (stok/kuota sisa 0,
            // setelah dikurangi pcs varian yang sama di keranjang ini).
            foreach ($paketLines as $line) {
                $habis = $this->ketersediaan->varianHabis($pakets[$line->paket->id], $tanggal, $perVarian->all());

                if ($habis->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'tanggal_ambil' => "Paket {$line->paket->nama} habis pada ".PreOrder::format($tanggal).' ('.$habis->implode(', ').' sudah habis). Pilih tanggal lain atau hapus paket dari keranjang.',
                    ]);
                }
            }

            $subtotalVarian = $lines->sum(fn (CartLine $line) => $variants[$line->variant->id]->harga_akhir * $line->jumlah);
            $subtotalPaket = $pakets->sum(fn (Package $paket) => $paket->harga * $paketLines->firstWhere(fn (CartPackageLine $l) => $l->paket->id === $paket->id)->jumlah);

            // Kupon: baris kupon dikunci agar batas pemakaian & "sekali per pelanggan" aman dari checkout bersamaan.
            // Diskon hanya dari item non-paket.
            $pelanggan = Auth::guard('customer')->user();
            $kupon = null;
            $diskon = 0;

            if ($kode = $this->cart->kodeKupon()) {
                $kupon = Coupon::denganTerpakai()->where('kode', $kode)->lockForUpdate()->first();
                $pesan = $this->kupon->pesanKesalahan($kupon, $pelanggan, $subtotalVarian);

                if ($pesan !== null) {
                    throw ValidationException::withMessages(['keranjang' => "Kupon {$kode} tidak bisa dipakai. {$pesan}"]);
                }

                $diskon = $kupon->diskonUntuk($subtotalVarian);
            }

            $order = Order::create([
                'customer_id' => $pelanggan?->id,
                'coupon_id' => $kupon?->id,
                'kode_kupon' => $kupon?->kode,
                'diskon' => $diskon,
                'kode_pesanan' => $this->kodeUnik(),
                'nama_pelanggan' => $data['nama_pelanggan'],
                'nomor_hp' => $data['nomor_hp'],
                'alamat' => $metode === ShippingMethod::Diantar ? $data['alamat'] : null,
                'metode_pengiriman' => $metode,
                'metode_pembayaran' => $pembayaran,
                'tanggal_ambil' => $tanggal,
                'status' => $pembayaran->butuhBukti() ? OrderStatus::MenungguPembayaran : OrderStatus::Dikonfirmasi,
                // Harga dihitung ulang dari data varian yang baru dikunci; total_harga = yang dibayar (setelah diskon).
                'total_harga' => $subtotalVarian + $subtotalPaket - $diskon,
            ]);

            foreach ($lines as $line) {
                $variant = $variants[$line->variant->id];

                $order->items()->create([
                    'product_variant_id' => $variant->id,
                    'jumlah' => $line->jumlah,
                    'harga_satuan' => $variant->harga_akhir, // snapshot harga saat checkout
                    'subtotal' => $variant->harga_akhir * $line->jumlah,
                ]);

                $variant->decrement('stok', $line->jumlah);
            }

            foreach ($paketLines as $line) {
                $paket = $pakets[$line->paket->id];

                $order->items()->create([
                    'package_id' => $paket->id,
                    'jumlah' => $line->jumlah,
                    'harga_satuan' => $paket->harga, // snapshot harga paket saat checkout
                    'subtotal' => $paket->harga * $line->jumlah,
                ]);
            }

            foreach ($perVarian as $variantId => $jumlah) {
                $kuotaVarian[$variantId]->increment('kuota_terpakai', $jumlah);
            }

            if (! $pembayaran->butuhBukti()) {
                // Tunai: catat tagihan yang akan dilunasi saat serah terima.
                $order->payments()->create([
                    'metode' => PaymentMethod::Cash,
                    'jumlah' => $order->total_harga,
                    'status' => PaymentStatus::MenungguPembayaran,
                ]);
            }

            $sumber = $pelanggan ? 'akun pelanggan' : 'tamu';

            $order->statusLogs()->create([
                'status_baru' => $order->status,
                'keterangan' => $pembayaran->butuhBukti()
                    ? "Pesanan dibuat oleh pelanggan (checkout {$sumber}, {$pembayaran->label()})."
                    : 'Pesanan tunai dibuat oleh pelanggan; dikonfirmasi otomatis, dibayar saat serah terima.',
            ]);

            return $order;
        });

        $this->cart->clear();

        return $order;
    }

    /**
     * Simpan bukti pembayaran (transfer/QRIS sesuai pilihan saat checkout) dan ubah status
     * pesanan menjadi Menunggu Verifikasi.
     *
     * @throws ValidationException jika pesanan tunai atau tidak sedang menunggu pembayaran
     */
    public function uploadProof(Order $order, UploadedFile $file): Payment
    {
        $this->ensureMenerimaBukti($order);

        $disk = config('burnbliss.bukti_bayar.disk');
        $path = $file->store(config('burnbliss.bukti_bayar.folder'), $disk); // nama file acak

        try {
            return DB::transaction(function () use ($order, $path) {
                // Kunci baris pesanan agar dua upload bersamaan tidak sama-sama diterima.
                $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                $this->ensureMenerimaBukti($order);
                $metode = $order->metode_pembayaran;

                $payment = $order->payments()->create([
                    'metode' => $metode,
                    'jumlah' => $order->total_harga,
                    'status' => PaymentStatus::MenungguVerifikasi,
                    'bukti_transfer' => $path,
                ]);

                $statusLama = $order->status;
                $order->update(['status' => OrderStatus::MenungguVerifikasi]);

                $order->statusLogs()->create([
                    'status_lama' => $statusLama,
                    'status_baru' => OrderStatus::MenungguVerifikasi,
                    'keterangan' => "Bukti pembayaran ({$metode->label()}) diunggah pelanggan.",
                ]);

                return $payment;
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($path); // jangan tinggalkan file yatim

            throw $e;
        }
    }

    private function ensureMenerimaBukti(Order $order): void
    {
        if (! $order->metode_pembayaran->butuhBukti()) {
            throw ValidationException::withMessages([
                'bukti' => 'Pesanan ini dibayar tunai saat serah terima, tidak perlu mengunggah bukti pembayaran.',
            ]);
        }

        if (! $order->status->menerimaBuktiBayar()) {
            throw ValidationException::withMessages([
                'bukti' => "Pesanan ini berstatus \"{$order->status->label()}\", bukti pembayaran tidak bisa diunggah lagi.",
            ]);
        }
    }

    /**
     * Nama untuk pesan ke pelanggan: nama produk; nama varian ikut disebut hanya bila produk punya lebih dari satu varian.
     */
    private function namaTampil(ProductVariant $variant): string
    {
        $produk = $variant->product;

        return $produk->variants()->count() > 1 ? "{$produk->nama} {$variant->nama_varian}" : $produk->nama;
    }

    /**
     * Ambil & kunci baris kuota untuk tanggal + varian; buat dengan kuota harian varian jika belum ada.
     */
    private function lockKuota(string $tanggal, int $variantId, int $kuotaHarian): DailyQuota
    {
        DailyQuota::query()->insertOrIgnore([
            'tanggal' => $tanggal,
            'product_variant_id' => $variantId,
            'kuota_maksimal' => $kuotaHarian,
            'kuota_terpakai' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DailyQuota::where('tanggal', $tanggal)
            ->where('product_variant_id', $variantId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Kode pesanan acak, mis. BNB-2026-K7QX9M (31^6 ≈ 887 juta kombinasi per tahun).
     */
    private function kodeUnik(): string
    {
        do {
            $acak = '';
            for ($i = 0; $i < self::PANJANG_KODE; $i++) {
                $acak .= self::ALFABET_KODE[random_int(0, strlen(self::ALFABET_KODE) - 1)];
            }
            $kode = 'BNB-'.now()->format('Y').'-'.$acak;
        } while (Order::where('kode_pesanan', $kode)->exists());

        return $kode;
    }
}
