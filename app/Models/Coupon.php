<?php

namespace App\Models;

use App\Enums\CouponType;
use App\Enums\OrderStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['kode', 'jenis', 'nilai', 'min_belanja', 'berlaku_sampai', 'batas_pemakaian', 'aktif'])]
class Coupon extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'jenis' => CouponType::class,
            'nilai' => 'integer',
            'min_belanja' => 'integer',
            'batas_pemakaian' => 'integer',
            'berlaku_sampai' => 'date:Y-m-d',
            'aktif' => 'boolean',
        ];
    }

    /**
     * Kode selalu disimpan huruf besar tanpa spasi.
     *
     * @return Attribute<string, string>
     */
    protected function kode(): Attribute
    {
        return Attribute::set(fn (string $value) => mb_strtoupper(trim($value)));
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Tambahkan terpakai_count: pesanan yang memakai kupon ini dan tidak dibatalkan
     * (pesanan batal mengembalikan kupon ke pemiliknya).
     *
     * @param  Builder<Coupon>  $query
     */
    #[Scope]
    protected function denganTerpakai(Builder $query): void
    {
        $query->withCount(['orders as terpakai_count' => fn (Builder $o) => $o->where('status', '!=', OrderStatus::Dibatalkan)]);
    }

    public function kedaluwarsa(?CarbonInterface $sekarang = null): bool
    {
        return $this->berlaku_sampai->endOfDay()->isBefore($sekarang ?? now());
    }

    public function jumlahTerpakai(): int
    {
        return $this->orders()->where('status', '!=', OrderStatus::Dibatalkan)->count();
    }

    public function habis(): bool
    {
        return $this->batas_pemakaian > 0 && ($this->terpakai_count ?? $this->jumlahTerpakai()) >= $this->batas_pemakaian;
    }

    /**
     * Besar diskon untuk dasar belanja (item non-paket), tidak pernah melebihi dasar itu.
     */
    public function diskonUntuk(int $dasar): int
    {
        $diskon = match ($this->jenis) {
            CouponType::Persen => intdiv($dasar * $this->nilai, 100),
            CouponType::Nominal => $this->nilai,
        };

        return max(0, min($diskon, $dasar));
    }

    public function labelDiskon(): string
    {
        return $this->jenis->teks($this->nilai);
    }
}
