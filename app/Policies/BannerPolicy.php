<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Banner;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Kelola banner: khusus Koordinator (seperti produk).
 */
class BannerPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->koordinator($user);
    }

    public function create(User $user): Response
    {
        return $this->koordinator($user);
    }

    public function update(User $user, Banner $banner): Response
    {
        return $this->koordinator($user);
    }

    public function delete(User $user, Banner $banner): Response
    {
        return $this->koordinator($user);
    }

    private function koordinator(User $user): Response
    {
        return $user->role === UserRole::Koordinator
            ? Response::allow()
            : Response::deny('Hanya Koordinator yang dapat mengelola banner Beranda.');
    }
}
