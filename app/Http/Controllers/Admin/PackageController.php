<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePackageRequest;
use App\Models\Package;
use App\Models\ProductVariant;
use App\Services\PackageManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * CRUD paket bundling (khusus Koordinator, lihat PackagePolicy & routes/web.php).
 */
class PackageController extends Controller
{
    public function __construct(private PackageManager $packages) {}

    public function index(): View
    {
        return view('admin.packages.index', ['packages' => Package::with('variants.product')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.packages.create', [
            'package' => new Package(['aktif' => true, 'harga' => 0, 'harga_normal' => 0]),
            'variants' => $this->semuaVarian(),
        ]);
    }

    public function store(SavePackageRequest $request): RedirectResponse
    {
        $package = $this->packages->save(new Package, $request->safe()->except(['gambar', 'variant_ids']), $request->file('gambar'), $request->validated('variant_ids', []));

        return redirect()->route('internal.packages.index')->with('status', "Paket \"{$package->nama}\" ditambahkan.");
    }

    public function edit(Package $package): View
    {
        return view('admin.packages.edit', ['package' => $package->load('variants'), 'variants' => $this->semuaVarian()]);
    }

    public function update(SavePackageRequest $request, Package $package): RedirectResponse
    {
        $package = $this->packages->save($package, $request->safe()->except(['gambar', 'variant_ids']), $request->file('gambar'), $request->validated('variant_ids', []));

        return redirect()->route('internal.packages.index')->with('status', "Paket \"{$package->nama}\" diperbarui.");
    }

    /**
     * Semua varian (per produk) untuk pilihan "varian penentu" di form paket.
     *
     * @return \Illuminate\Support\Collection<int, \Illuminate\Support\Collection<int, ProductVariant>>
     */
    private function semuaVarian(): \Illuminate\Support\Collection
    {
        return ProductVariant::with('product')->get()
            ->sortBy(fn (ProductVariant $v) => $v->product->nama.'|'.$v->nama_varian)
            ->groupBy(fn (ProductVariant $v) => $v->product->nama);
    }

    public function destroy(Package $package): RedirectResponse
    {
        $this->packages->delete($package);

        return redirect()->route('internal.packages.index')
            ->with('status', "Paket \"{$package->nama}\" dihapus dan tidak lagi tampil di toko.");
    }
}
