<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Package;
use App\Services\CartService;
use App\Services\PackageAvailability;
use App\Support\PreOrder;
use Illuminate\View\View;

/**
 * Halaman statis toko: Tentang Kami, Promo, Lokasi, dan halaman info/legal (slug di config/info-pages.php).
 */
class PageController extends Controller
{
    public function about(): View
    {
        return view('pages.about');
    }

    /**
     * Promo: paket bundling aktif. Paket pertama menjadi sorotan di bagian atas halaman.
     */
    public function promo(CartService $cart, PackageAvailability $ketersediaan): View
    {
        $pakets = Package::aktif()->with('variants.product')->orderBy('id')->get();
        $tanggalDipilih = $cart->tanggal() ?? PreOrder::tanggalPertama()->toDateString();

        // Kupon tampil untuk semua pengunjung (aktif); yang sudah kedaluwarsa dalam 30 hari terakhir tetap terlihat.
        $kupons = Coupon::denganTerpakai()
            ->where('aktif', true)
            ->whereDate('berlaku_sampai', '>=', now()->subDays(30))
            ->orderBy('berlaku_sampai')
            ->get()
            // Yang masih berlaku di depan, yang sudah kedaluwarsa di belakang.
            ->sortBy(fn (Coupon $k) => ($k->kedaluwarsa() ? '1' : '0').$k->berlaku_sampai->toDateString().$k->id)
            ->values();

        return view('pages.promo', [
            'kupons' => $kupons,
            'kuponDipakai' => auth('customer')->user()?->orders()->whereNotNull('coupon_id')->where('status', '!=', 'dibatalkan')->pluck('coupon_id')->all() ?? [],
            'pakets' => $pakets,
            'paketHabis' => $ketersediaan->idHabis($pakets, $tanggalDipilih),
            'paketModal' => $pakets->mapWithKeys(fn (Package $p) => [$p->id => [
                'id' => $p->id,
                'nama' => $p->nama,
                'deskripsi' => $p->deskripsi,
                'badge' => $p->label_badge,
                'gambar' => $p->gambar_url,
                'isi' => $p->daftar_isi,
                'harga' => $p->harga,
                'hemat' => $p->hemat,
                'penentu' => $p->variants->map(fn ($v) => ['id' => $v->id, 'nama' => $v->product->nama.' '.$v->nama_varian])->values(),
            ]]),
            'tanggalMin' => PreOrder::tanggalMin()->toDateString(),
            'tanggalMaks' => PreOrder::tanggalMaks()->toDateString(),
            'tanggalDipilih' => $tanggalDipilih,
        ]);
    }

    public function location(): View
    {
        return view('pages.location');
    }

    public function info(string $slug): View
    {
        $halaman = config("info-pages.{$slug}");

        abort_if($halaman === null, 404);

        return view('pages.info', ['halaman' => $halaman, 'slug' => $slug]);
    }
}
