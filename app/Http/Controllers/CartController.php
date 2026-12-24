<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartItemRequest;
use App\Http\Requests\PackageItemRequest;
use App\Services\CartLine;
use App\Services\CartPackageLine;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\PackageAvailability;
use App\Support\Aturan;
use App\Support\PreOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Keranjang tamu. Endpoint POST mengembalikan JSON untuk request AJAX (jQuery),
 * dan redirect + flash message untuk form biasa (fallback tanpa JavaScript).
 * Kegagalan validasi/stok otomatis menjadi HTTP 422 { message, errors } untuk AJAX.
 */
class CartController extends Controller
{
    public function __construct(private CartService $cart, private PackageAvailability $ketersediaan) {}

    public function index(): View
    {
        $lines = $this->cart->lines();

        $paketLines = $this->cart->paketLines();

        return view('cart.index', [
            'lines' => $lines,
            'paketLines' => $paketLines,
            'ringkasan' => $this->cart->ringkasan($lines, $paketLines),
            'total' => $this->cart->total($lines, $paketLines),
        ]);
    }

    /**
     * Pasang kode kupon (hanya pelanggan yang login). Form biasa: hasilnya ditampilkan lewat flash.
     */
    public function pakaiKupon(Request $request, CouponService $kupon): RedirectResponse
    {
        $request->validate(['kode' => ['required', 'string', 'max:30', 'regex:'.Aturan::KODE_KUPON]], [
            'kode.required' => 'Masukkan kode kupon dulu.',
            'kode.regex' => 'Kode kupon hanya berisi huruf dan angka.',
        ]);

        $found = $kupon->cari($request->string('kode')->toString());
        $pesan = $kupon->pesanKesalahan($found, Auth::guard('customer')->user(), $this->cart->totalNonPaket());

        if ($pesan !== null) {
            return back()->withInput()->with('kupon_error', $pesan);
        }

        $this->cart->pasangKupon($found->kode);

        return back()->with('status', "Kupon {$found->kode} terpasang.");
    }

    public function lepasKupon(): RedirectResponse
    {
        $this->cart->lepasKupon();

        return back()->with('status', 'Kupon dilepas.');
    }

    public function add(CartItemRequest $request): JsonResponse|RedirectResponse
    {
        $variant = $request->variant();

        if ($request->filled('tanggal_ambil')) {
            if (PreOrder::hariLibur($request->string('tanggal_ambil')->toString())) {
                throw ValidationException::withMessages(['tanggal_ambil' => 'Toko tutup hari Minggu. Pilih tanggal Senin sampai Sabtu, H+1 sampai H+14.']);
            }

            $this->cart->setTanggal($request->string('tanggal_ambil')->toString());
        }

        $this->cart->add($variant, $request->integer('jumlah', 1));

        return $this->respond($request, "{$variant->product->nama} ditambahkan ke keranjang.", $variant->id);
    }

    public function update(CartItemRequest $request): JsonResponse|RedirectResponse
    {
        $variant = $request->variant();
        $this->cart->update($variant, $request->integer('jumlah'));

        return $this->respond($request, "Jumlah {$variant->nama_varian} diperbarui.", $variant->id);
    }

    public function remove(CartItemRequest $request): JsonResponse|RedirectResponse
    {
        $this->cart->remove($request->integer('variant_id'));

        return $this->respond($request, 'Item dihapus dari keranjang.');
    }

    public function addPaket(PackageItemRequest $request): JsonResponse|RedirectResponse
    {
        $paket = $request->paket();
        $tanggalDipilih = $request->filled('tanggal_ambil') ? $request->string('tanggal_ambil')->toString() : null;

        if ($tanggalDipilih !== null && PreOrder::hariLibur($tanggalDipilih)) {
            throw ValidationException::withMessages(['tanggal_ambil' => 'Toko tutup hari Minggu. Pilih tanggal Senin sampai Sabtu, H+1 sampai H+14.']);
        }

        // Paket habis bila salah satu varian penentunya habis (stok/kuota) pada tanggal ambil.
        $tanggal = $tanggalDipilih ?? $this->cart->tanggal() ?? PreOrder::tanggalPertama()->toDateString();
        $habis = $this->ketersediaan->varianHabis($paket, $tanggal);

        if ($habis->isNotEmpty()) {
            throw ValidationException::withMessages([
                'tanggal_ambil' => "Paket {$paket->nama} habis pada ".PreOrder::format($tanggal).' ('.$habis->implode(', ').' sudah habis). Pilih tanggal lain.',
            ]);
        }

        if ($tanggalDipilih !== null) {
            $this->cart->setTanggal($tanggalDipilih);
        }

        $this->cart->addPaket($paket, $request->integer('jumlah', 1));

        return $this->respond($request, "{$paket->nama} ditambahkan ke keranjang.", paketId: $paket->id);
    }

    public function updatePaket(PackageItemRequest $request): JsonResponse|RedirectResponse
    {
        $paket = $request->paket();
        $this->cart->updatePaket($paket, $request->integer('jumlah'));

        return $this->respond($request, "Jumlah {$paket->nama} diperbarui.", paketId: $paket->id);
    }

    public function removePaket(PackageItemRequest $request): JsonResponse|RedirectResponse
    {
        $this->cart->removePaket($request->integer('paket_id'));

        return $this->respond($request, 'Item dihapus dari keranjang.');
    }

    private function respond(Request $request, string $message, ?int $variantId = null, ?int $paketId = null): JsonResponse|RedirectResponse
    {
        if (! $request->expectsJson()) {
            return back()->with('status', $message);
        }

        $lines = $this->cart->lines();
        $paketLines = $this->cart->paketLines();
        $ringkasan = $this->cart->ringkasan($lines, $paketLines);
        $line = $variantId ? $lines->first(fn (CartLine $l) => $l->variant->id === $variantId) : null;
        $paketLine = $paketId ? $paketLines->first(fn (CartPackageLine $l) => $l->paket->id === $paketId) : null;

        return response()->json([
            'success' => true,
            'message' => $message,
            'cart_count' => $lines->sum(fn (CartLine $l) => $l->jumlah) + $paketLines->sum(fn (CartPackageLine $l) => $l->jumlah),
            ...$ringkasan->toArray(),
            'item' => ($line ?? $paketLine)?->toArray(),
        ]);
    }
}
