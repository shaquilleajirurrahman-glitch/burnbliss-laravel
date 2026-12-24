<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Kelola kupon: khusus Koordinator (seperti produk).
 */
class CouponPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->koordinator($user);
    }

    public function create(User $user): Response
    {
        return $this->koordinator($user);
    }

    public function update(User $user, Coupon $coupon): Response
    {
        return $this->koordinator($user);
    }

    public function delete(User $user, Coupon $coupon): Response
    {
        return $this->koordinator($user);
    }

    private function koordinator(User $user): Response
    {
        return $user->role === UserRole::Koordinator
            ? Response::allow()
            : Response::deny('Hanya Koordinator yang dapat mengelola kupon.');
    }
}
