<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\DailyQuota;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Kuota produksi harian.
 *  - Koordinator : lihat, atur, ubah, hapus.
 *  - Koordinator : lihat, atur, ubah (mengatur kapasitas produksi adalah tugasnya), tidak bisa hapus.
 *  - Staf        : tidak punya akses.
 */
class DailyQuotaPolicy
{
    public function viewAny(User $user): Response
    {
        return $this->koordinator($user);
    }

    public function create(User $user): Response
    {
        return $this->koordinator($user);
    }

    public function update(User $user, DailyQuota $quota): Response
    {
        return $this->koordinator($user);
    }

    public function delete(User $user, DailyQuota $quota): Response
    {
        return $this->koordinator($user);
    }

    private function koordinator(User $user): Response
    {
        return $user->role === UserRole::Koordinator
            ? Response::allow()
            : Response::deny('Hanya Koordinator yang dapat mengatur kuota produksi.');
    }
}
