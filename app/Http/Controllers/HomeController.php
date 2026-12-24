<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Package;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Beranda: produk terlaris (urut jumlah terjual pada pesanan yang tidak dibatalkan),
     * kategori dengan dua produk contoh, pita promo, dan cerita kami.
     */
    public function index(): View
    {
        $terjual = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->where('orders.status', '!=', OrderStatus::Dibatalkan->value)
            ->groupBy('product_variants.product_id')
            ->selectRaw('product_variants.product_id as id, SUM(order_items.jumlah) as total')
            ->pluck('total', 'id');

        $produk = Product::query()
            ->with(['category', 'variants' => fn ($q) => $q->orderBy('id')])
            ->whereHas('variants')
            // Produk di kategori nonaktif ikut disembunyikan (sama seperti di halaman Menu).
            ->where(fn ($q) => $q->whereNull('category_id')->orWhereHas('category', fn ($c) => $c->where('aktif', true)))
            ->orderBy('id')
            ->get();

        // Urut terlaris; produk tanpa penjualan mengikuti urutan katalog (sort stabil).
        $terlaris = $produk
            ->sortByDesc(fn (Product $p) => (int) ($terjual[$p->id] ?? 0))
            ->take(4)
            ->values();

        $kategori = Category::query()
            ->where('aktif', true)
            ->where('tampil_di_menu', true)
            ->orderBy('urutan')
            ->get()
            ->each(fn (Category $c) => $c->setRelation('products', $produk->where('category_id', $c->id)->values()));

        return view('home', [
            'banners' => Banner::tayang()->get(),
            'terlaris' => $terlaris,
            'kategori' => $kategori,
            'promoPaket' => Package::aktif()->orderBy('id')->first(),
        ]);
    }
}
