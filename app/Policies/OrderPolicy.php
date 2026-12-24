<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Hak akses pesanan. Admin sengaja DITOLAK di semua aksi: data penjualan milik Koordinator.
 */
class OrderPolicy
{
    public function viewAny(User $user): Response
    {
        return $user->role->bolehOperasional()
            ? Response::allow()
            : Response::deny('Admin tidak memiliki akses ke data pesanan.');
    }

    public function viewFinancials(User $user): Response
    {
        return $this->koordinator($user, 'Hanya Koordinator yang dapat melihat data pembayaran, laporan, dan omzet.');
    }

    public function verifyPayment(User $user, Order $order): Response
    {
        return $this->koordinator($user, 'Hanya Koordinator yang dapat memverifikasi pembayaran.');
    }

    public function cancel(User $user, Order $order): Response
    {
        return $this->koordinator($user, 'Hanya Koordinator yang dapat membatalkan pesanan.');
    }

    public function markCashPaid(User $user, Order $order): Response
    {
        if ($user->role === UserRole::Koordinator
            || ($user->role === UserRole::Staf && in_array($order->status, [OrderStatus::Siap, OrderStatus::Selesai], true))) {
            return Response::allow();
        }

        return Response::deny($user->role === UserRole::Admin
            ? 'Admin tidak memiliki akses ke data pesanan.'
            : 'Pembayaran tunai baru bisa ditandai lunas saat pesanan Siap Diambil/Dikirim atau Selesai.');
    }

    public function updateStatus(User $user, Order $order): Response
    {
        if ($user->role === UserRole::Koordinator
            || ($user->role === UserRole::Staf && $order->status->isAntreanProduksi())) {
            return Response::allow();
        }

        return Response::deny($user->role === UserRole::Admin
            ? 'Admin tidak memiliki akses ke data pesanan.'
            : 'Pesanan ini belum masuk antrean produksi.');
    }

    private function koordinator(User $user, string $pesan): Response
    {
        return $user->role === UserRole::Koordinator ? Response::allow() : Response::deny($pesan);
    }
}
