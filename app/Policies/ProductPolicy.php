<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Kelola produk & varian: khusus Koordinator (Admin & Staf mendapat 403).
 */
class ProductPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->koordinator($user);
    }

    public function create(User $user): Response
    {
        return $this->koordinator($user);
    }

    public function update(User $user, Product $product): Response
    {
        return $this->koordinator($user);
    }

    public function delete(User $user, Product $product): Response
    {
        return $this->koordinator($user);
    }

    private function koordinator(User $user): Response
    {
        return $user->role === UserRole::Koordinator
            ? Response::allow()
            : Response::deny('Hanya Koordinator yang dapat mengelola produk.');
    }
}
