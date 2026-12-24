<?php

namespace App\Services;

use App\Models\Package;
use App\Models\ProductVariant;
use App\Support\PreOrder;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Keranjang belanja tamu (guest) yang disimpan di session Laravel.
 *
 * Isi session hanya `cart => [variant_id => jumlah]`. Nama, harga, dan stok selalu
 * dibaca ulang dari database, sehingga harga tidak bisa dimanipulasi dari sisi klien
 * dan perubahan harga oleh admin langsung berlaku.
 */
class CartService
{
    public const SESSION_KEY = 'cart';

    public const SESSION_TANGGAL = 'cart_tanggal';

    /** Paket bundling: paket_id => jumlah (terpisah dari varian karena tanpa stok/kuota). */
    public const SESSION_PAKET = 'cart_paket';

    /** Kode kupon yang dipasang pelanggan (divalidasi ulang tiap kali ringkasan dihitung). */
    public const SESSION_KUPON = 'cart_kupon';

    public const MAKS_PER_ITEM = 99;

    public function __construct(private Session $session, private CouponService $kupon) {}

    /**
     * @return array<int, int> variant_id => jumlah
     */
    public function raw(): array
    {
        return $this->session->get(self::SESSION_KEY, []);
    }

    /**
     * Total kuantitas semua item (angka di badge navbar).
     */
    public function count(): int
    {
        return array_sum($this->raw()) + array_sum($this->rawPaket());
    }

    /**
     * @return array<int, int> package_id => jumlah
     */
    public function rawPaket(): array
    {
        return $this->session->get(self::SESSION_PAKET, []);
    }

    public function addPaket(Package $paket, int $jumlah = 1): void
    {
        $this->putPaket($paket->id, min(self::MAKS_PER_ITEM, ($this->rawPaket()[$paket->id] ?? 0) + $jumlah));
    }

    /**
     * @throws ValidationException jika paket belum ada di keranjang
     */
    public function updatePaket(Package $paket, int $jumlah): void
    {
        $this->ensurePaketInCart($paket->id);
        $this->putPaket($paket->id, $jumlah);
    }

    /**
     * @throws ValidationException jika paket tidak ada di keranjang
     */
    public function removePaket(int $paketId): void
    {
        $this->ensurePaketInCart($paketId);

        $cart = $this->rawPaket();
        unset($cart[$paketId]);
        $this->session->put(self::SESSION_PAKET, $cart);
    }

    /**
     * Baris paket beserta data terbaru. Paket yang dinonaktifkan/dihapus admin dibuang dari session.
     *
     * @return Collection<int, CartPackageLine>
     */
    public function paketLines(): Collection
    {
        $raw = $this->rawPaket();

        if ($raw === []) {
            return collect();
        }

        $pakets = Package::aktif()->whereIn('id', array_keys($raw))->get()->keyBy('id');
        $valid = array_intersect_key($raw, $pakets->all());

        if (count($valid) !== count($raw)) {
            $this->session->put(self::SESSION_PAKET, $valid);
        }

        return collect($valid)
            ->map(fn (int $jumlah, int $id) => new CartPackageLine($pakets[$id], $jumlah))
            ->values();
    }

    public function quantity(int $variantId): int
    {
        return $this->raw()[$variantId] ?? 0;
    }

    public function has(int $variantId): bool
    {
        return array_key_exists($variantId, $this->raw());
    }

    /**
     * Tambah item; jika varian sudah ada, jumlahnya ditambahkan.
     *
     * @throws ValidationException jika melebihi stok
     */
    public function add(ProductVariant $variant, int $jumlah = 1): void
    {
        $baru = $this->quantity($variant->id) + $jumlah;

        $this->ensureStock($variant, $baru);
        $this->put($variant->id, $baru);
    }

    /**
     * Set jumlah item yang sudah ada di keranjang.
     *
     * @throws ValidationException jika item belum ada atau melebihi stok
     */
    public function update(ProductVariant $variant, int $jumlah): void
    {
        $this->ensureInCart($variant->id);
        $this->ensureStock($variant, $jumlah);
        $this->put($variant->id, $jumlah);
    }

    /**
     * @throws ValidationException jika item tidak ada di keranjang
     */
    public function remove(int $variantId): void
    {
        $this->ensureInCart($variantId);

        $cart = $this->raw();
        unset($cart[$variantId]);
        $this->session->put(self::SESSION_KEY, $cart);
    }

    public function clear(): void
    {
        $this->session->forget([self::SESSION_KEY, self::SESSION_PAKET, self::SESSION_TANGGAL, self::SESSION_KUPON]);
    }

    /**
     * Tanggal ambil/kirim yang dipilih di modal produk. Satu pesanan hanya satu tanggal,
     * jadi tanggal terakhir yang dipilih berlaku untuk seluruh keranjang.
     */
    public function tanggal(): ?string
    {
        $tanggal = $this->session->get(self::SESSION_TANGGAL);

        // Tanggal yang sudah lewat (keranjang menginap) tidak dipakai lagi.
        if ($tanggal && $tanggal < PreOrder::tanggalMin()->toDateString()) {
            $this->session->forget(self::SESSION_TANGGAL);

            return null;
        }

        return $tanggal;
    }

    public function setTanggal(string $tanggal): void
    {
        $this->session->put(self::SESSION_TANGGAL, $tanggal);
    }

    /**
     * Baris keranjang beserta data varian terbaru dari database. Item yang variannya
     * sudah dihapus admin otomatis dibuang dari session.
     *
     * @return Collection<int, CartLine>
     */
    public function lines(): Collection
    {
        $raw = $this->raw();

        if ($raw === []) {
            return collect();
        }

        $variants = ProductVariant::with('product')
            ->whereIn('id', array_keys($raw))
            ->whereHas('product')
            ->get()
            ->keyBy('id');

        $valid = array_intersect_key($raw, $variants->all());

        if (count($valid) !== count($raw)) {
            $this->session->put(self::SESSION_KEY, $valid);
        }

        return collect($valid)
            ->map(fn (int $jumlah, int $id) => new CartLine($variants[$id], $jumlah))
            ->values();
    }

    /**
     * Total semua item (varian + paket).
     *
     * @param  Collection<int, CartLine>|null  $lines  hasil lines() agar tidak query ulang
     * @param  Collection<int, CartPackageLine>|null  $paketLines  hasil paketLines()
     */
    public function total(?Collection $lines = null, ?Collection $paketLines = null): int
    {
        return ($lines ?? $this->lines())->sum(fn (CartLine $line) => $line->subtotal())
            + ($paketLines ?? $this->paketLines())->sum(fn (CartPackageLine $line) => $line->subtotal());
    }

    /**
     * Subtotal item non-paket saja (dasar diskon kupon: kupon tidak berlaku untuk paket).
     */
    public function totalNonPaket(?Collection $lines = null): int
    {
        return ($lines ?? $this->lines())->sum(fn (CartLine $line) => $line->subtotal());
    }

    public function kodeKupon(): ?string
    {
        return $this->session->get(self::SESSION_KUPON);
    }

    public function pasangKupon(string $kode): void
    {
        $this->session->put(self::SESSION_KUPON, mb_strtoupper(trim($kode)));
    }

    public function lepasKupon(): void
    {
        $this->session->forget(self::SESSION_KUPON);
    }

    /**
     * Ringkasan harga + kupon. Kupon divalidasi ulang di sini; jika sudah tidak berlaku (pelanggan keluar,
     * belanja turun di bawah minimum, dsb.) kupon dilepas dan alasannya di-flash ke 'kupon_error'.
     *
     * @param  Collection<int, CartLine>|null  $lines
     * @param  Collection<int, CartPackageLine>|null  $paketLines
     */
    public function ringkasan(?Collection $lines = null, ?Collection $paketLines = null): CartSummary
    {
        $lines ??= $this->lines();
        $paketLines ??= $this->paketLines();
        $subtotal = $this->total($lines, $paketLines);
        $kode = $this->kodeKupon();

        if ($kode === null) {
            return new CartSummary($subtotal, 0);
        }

        $dasar = $this->totalNonPaket($lines);
        $kupon = $this->kupon->cari($kode);
        $pesan = $this->kupon->pesanKesalahan($kupon, Auth::guard('customer')->user(), $dasar);

        if ($pesan !== null) {
            $this->lepasKupon();
            $this->session->flash('kupon_error', "Kupon {$kode} dilepas. {$pesan}");

            return new CartSummary($subtotal, 0);
        }

        return new CartSummary($subtotal, $kupon->diskonUntuk($dasar), $kupon);
    }

    private function put(int $variantId, int $jumlah): void
    {
        $cart = $this->raw();
        $cart[$variantId] = $jumlah;
        $this->session->put(self::SESSION_KEY, $cart);
    }

    private function putPaket(int $paketId, int $jumlah): void
    {
        $cart = $this->rawPaket();
        $cart[$paketId] = $jumlah;
        $this->session->put(self::SESSION_PAKET, $cart);
    }

    private function ensurePaketInCart(int $paketId): void
    {
        if (! array_key_exists($paketId, $this->rawPaket())) {
            throw ValidationException::withMessages([
                'paket_id' => 'Paket tersebut tidak ada di keranjang.',
            ]);
        }
    }

    private function ensureInCart(int $variantId): void
    {
        if (! $this->has($variantId)) {
            throw ValidationException::withMessages([
                'variant_id' => 'Item tersebut tidak ada di keranjang.',
            ]);
        }
    }

    private function ensureStock(ProductVariant $variant, int $jumlah): void
    {
        if ($jumlah <= $variant->stok) {
            return;
        }

        throw ValidationException::withMessages([
            'jumlah' => $variant->stok === 0
                ? "Maaf, {$variant->nama_varian} sedang habis."
                : "Stok {$variant->nama_varian} hanya tersisa {$variant->stok}.",
        ]);
    }
}
