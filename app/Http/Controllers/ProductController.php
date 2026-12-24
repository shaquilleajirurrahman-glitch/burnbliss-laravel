<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DailyQuota;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Support\Aturan;
use App\Support\Pencarian;
use App\Support\PreOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Halaman Menu: produk per kategori. Filter lewat ?kategori={slug} dan pencarian ?q= (nama, tagline, deskripsi).
     */
    public function index(Request $request, CartService $cart): View
    {
        $kategori = Category::query()
            ->where('aktif', true)
            ->where('tampil_di_menu', true)
            ->orderBy('urutan')
            ->get();

        // Slug kategori hanya huruf kecil/angka/strip; kata kunci dibersihkan dari karakter di luar daftar putih.
        $slug = preg_match(Aturan::SLUG, $request->string('kategori')->toString()) === 1 ? $request->string('kategori')->toString() : '';
        $q = Pencarian::bersihkan($request->string('q')->toString());

        $kelompok = $kategori
            ->when($slug !== '', fn ($semua) => $semua->where('slug', $slug))
            ->each(fn (Category $c) => $c->setRelation('products', $c->products()
                ->with(['variants' => fn ($v) => $v->orderBy('id'), 'variants.product'])
                ->whereHas('variants')
                ->when($q !== '', fn ($p) => $p->where(fn ($w) => $w
                    ->whereRaw("nama like ? escape '!'", [Pencarian::pola($q)])
                    ->orWhereRaw("tagline like ? escape '!'", [Pencarian::pola($q)])
                    ->orWhereRaw("deskripsi like ? escape '!'", [Pencarian::pola($q)])))
                ->orderBy('id')
                ->get()))
            ->filter(fn (Category $c) => $c->products->isNotEmpty())
            ->values();

        // Produk tanpa kategori (mis. baru ditambah admin) tetap tampil, di grup terakhir, supaya tidak hilang dari menu.
        if ($slug === '') {
            $lainnya = Product::query()
                ->whereNull('category_id')
                ->with(['variants' => fn ($v) => $v->orderBy('id'), 'variants.product'])
                ->whereHas('variants')
                ->when($q !== '', fn ($p) => $p->where(fn ($w) => $w
                    ->whereRaw("nama like ? escape '!'", [Pencarian::pola($q)])
                    ->orWhereRaw("tagline like ? escape '!'", [Pencarian::pola($q)])
                    ->orWhereRaw("deskripsi like ? escape '!'", [Pencarian::pola($q)])))
                ->orderBy('id')
                ->get();

            if ($lainnya->isNotEmpty()) {
                $kelompok->push((new Category(['nama' => 'Menu Lainnya']))->setRelation('products', $lainnya));
            }
        }

        $produkModal = $kelompok->flatMap(fn (Category $c) => $c->products)->mapWithKeys(fn (Product $p) => [$p->id => [
            'id' => $p->id,
            'nama' => $p->nama,
            'deskripsi' => $p->deskripsi,
            'badge' => $p->badge,
            'gambar' => $p->gambar_url,
            'varian' => $p->variants->map(fn (ProductVariant $v) => [
                'id' => $v->id,
                'nama' => $v->nama_varian,
                'harga' => $v->harga_akhir,
                'stok' => $v->stok,
            ])->values(),
        ]]);

        return view('catalog.index', [
            'kategori' => $kategori,
            'kelompok' => $kelompok,
            'aktif' => $slug,
            'q' => $q,
            'produkModal' => $produkModal,
            'tanggalMin' => PreOrder::tanggalMin()->toDateString(),
            'tanggalMaks' => PreOrder::tanggalMaks()->toDateString(),
            'tanggalDipilih' => $cart->tanggal() ?? PreOrder::tanggalPertama()->toDateString(),
        ]);
    }

    /**
     * Sisa kuota tiap varian pada satu tanggal (untuk modal produk): kuota harian dikurangi terpakai,
     * dibatasi stok. JSON { variant_id: sisa }.
     */
    public function kuota(Request $request): JsonResponse
    {
        $tanggal = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.PreOrder::tanggalMin()->toDateString(), 'before_or_equal:'.PreOrder::tanggalMaks()->toDateString()],
        ])['tanggal'];

        if (PreOrder::hariLibur($tanggal)) {
            return response()->json(['message' => 'Toko tutup pada hari Minggu. Pilih tanggal lain.'], 422);
        }

        $kuota = DailyQuota::where('tanggal', $tanggal)->get()->keyBy('product_variant_id');

        $sisa = ProductVariant::query()->get(['id', 'stok', 'kuota_harian'])->mapWithKeys(function (ProductVariant $v) use ($kuota) {
            $k = $kuota->get($v->id);
            $sisaKuota = $k ? $k->sisa() : $v->kuota_harian;

            return [$v->id => max(0, min($v->stok, $sisaKuota))];
        });

        return response()->json(['tanggal' => $tanggal, 'label' => PreOrder::format($tanggal), 'sisa' => $sisa]);
    }
}
