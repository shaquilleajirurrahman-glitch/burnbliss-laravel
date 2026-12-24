<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCouponRequest;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * CRUD kupon (khusus Koordinator, lihat CouponPolicy & routes/web.php).
 * Hapus = soft delete: kode tetap tercatat di pesanan yang pernah memakainya.
 */
class CouponController extends Controller
{
    public function index(): View
    {
        return view('admin.coupons.index', ['coupons' => Coupon::denganTerpakai()->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.coupons.create', [
            'coupon' => new Coupon(['jenis' => CouponType::Persen, 'nilai' => 0, 'min_belanja' => 0, 'batas_pemakaian' => 0, 'aktif' => true]),
        ]);
    }

    public function store(SaveCouponRequest $request): RedirectResponse
    {
        $coupon = Coupon::create($request->validated());

        return redirect()->route('internal.coupons.index')->with('status', "Kupon {$coupon->kode} ditambahkan.");
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.edit', ['coupon' => $coupon]);
    }

    public function update(SaveCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($request->validated());

        return redirect()->route('internal.coupons.index')->with('status', "Kupon {$coupon->kode} diperbarui.");
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return redirect()->route('internal.coupons.index')
            ->with('status', "Kupon {$coupon->kode} dihapus dan tidak lagi bisa dipakai.");
    }
}
