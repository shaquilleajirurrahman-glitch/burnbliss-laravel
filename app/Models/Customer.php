<?php

namespace App\Models;

use App\Notifications\CustomerResetPassword;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// Customer = akun pelanggan opsional (guard "customer"), terpisah dari User internal.
// Tamu tetap bisa checkout tanpa akun; akun hanya menambah riwayat pesanan, kupon, dan isian otomatis.
#[Fillable(['name', 'email', 'phone', 'password'])]
#[Hidden(['password', 'remember_token'])]
class Customer extends Authenticatable
{
    use Notifiable;

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Nama depan untuk sapaan "Halo, Siti".
     */
    public function namaDepan(): string
    {
        return explode(' ', trim($this->name))[0];
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new CustomerResetPassword($token));
    }
}
