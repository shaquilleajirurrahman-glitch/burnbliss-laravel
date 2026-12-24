<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveBannerRequest;
use App\Models\Banner;
use App\Services\BannerManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * CRUD banner Beranda (khusus Koordinator, lihat BannerPolicy & routes/web.php).
 */
class BannerController extends Controller
{
    public function __construct(private BannerManager $banners) {}

    public function index(): View
    {
        return view('admin.banners.index', ['banners' => Banner::orderBy('urutan')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.banners.create', ['banner' => new Banner([
            'urutan' => (int) Banner::max('urutan') + 1,
            'mulai_tayang' => now(),
            'tautan' => '/menu',
            'aktif' => true,
        ])]);
    }

    public function store(SaveBannerRequest $request): RedirectResponse
    {
        $banner = $this->banners->save(new Banner, $request->safe()->except('gambar'), $request->file('gambar'));

        return redirect()->route('internal.banners.index')->with('status', "Banner \"{$banner->judul}\" ditambahkan.");
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.edit', ['banner' => $banner]);
    }

    public function update(SaveBannerRequest $request, Banner $banner): RedirectResponse
    {
        $banner = $this->banners->save($banner, $request->safe()->except('gambar'), $request->file('gambar'));

        return redirect()->route('internal.banners.index')->with('status', "Banner \"{$banner->judul}\" diperbarui.");
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $this->banners->delete($banner);

        return redirect()->route('internal.banners.index')->with('status', "Banner \"{$banner->judul}\" dihapus.");
    }
}
