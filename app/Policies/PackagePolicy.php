<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Package;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Kelola paket bundling: khusus Koordinator (seperti produk).
 */
class PackagePolicy
{
    public function viewAny(User $user): Response
    {
        return $this->koordinator($user);
    }

    public function create(User $user): Response
    {
        return $this->koordinator($user);
    }

    public function update(User $user, Package $package): Response
    {
        return $this->koordinator($user);
    }

    public function delete(User $user, Package $package): Response
    {
        return $this->koordinator($user);
    }

    private function koordinator(User $user): Response
    {
        return $user->role === UserRole::Koordinator
            ? Response::allow()
            : Response::deny('Hanya Koordinator yang dapat mengelola paket bundling.');
    }
}
