<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UpdateProfileRequest;
use App\Models\Coupon;
use App\Models\Customer;
use App\Services\CouponService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Area akun pelanggan: profil, riwayat pesanan, dan kupon.
 */
class AccountController extends Controller
{
    public function profile(): View
    {
        return view('customer.account.profile', ['customer' => $this->customer()]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        $this->customer()->update($request->validated());

        return redirect()->route('customer.profile')->with('status', 'Perubahan disimpan.');
    }

    public function orders(): View
    {
        $orders = $this->customer()->orders()
            ->with(['items.productVariant.product', 'items.package'])
            ->latest('id')
            ->get();

        return view('customer.account.orders', ['orders' => $orders]);
    }

    /**
     * Semua kupon yang masih tampil di toko, ditambah kupon yang pernah dipakai pelanggan ini
     * (walau kemudian dinonaktifkan), lengkap dengan statusnya untuk pelanggan ini.
     */
    public function coupons(CouponService $service): View
    {
        $customer = $this->customer();

        $dipakai = $customer->orders()->whereNotNull('coupon_id')->where('status', '!=', 'dibatalkan')
            ->get()->keyBy('coupon_id');

        $kupons = Coupon::denganTerpakai()
            ->where(fn ($q) => $q->where('aktif', true)->orWhereIn('id', $dipakai->keys()))
            ->orderBy('berlaku_sampai', 'desc')
            ->get()
            ->map(fn (Coupon $k) => [
                'kupon' => $k,
                'status' => $service->statusUntuk($k, $customer),
                'dipakai_pada' => $dipakai->get($k->id)?->created_at,
            ])
            // Yang masih bisa dipakai di atas, lalu yang sudah dipakai, lalu kedaluwarsa/habis.
            ->sortBy(fn (array $baris) => ['tersedia' => 0, 'dipakai' => 1, 'habis' => 2, 'kedaluwarsa' => 3][$baris['status']])
            ->values();

        return view('customer.account.coupons', ['kupons' => $kupons]);
    }

    private function customer(): Customer
    {
        /** @var Customer */
        return auth('customer')->user();
    }
}
