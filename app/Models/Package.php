<?php

namespace App\Models;

use App\Support\Rupiah;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * Paket bundling: beberapa item dijual dengan harga khusus. Tanpa stok/kuota sendiri dan tanpa kupon.
 * Ketersediaannya mengikuti "varian penentu" (opsional): lihat PackageAvailability.
 */
#[Fillable(['nama', 'deskripsi', 'isi', 'harga', 'harga_normal', 'badge', 'gambar', 'aktif'])]
class Package extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return [
            'harga' => 'integer',
            'harga_normal' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    /**
     * Varian penentu ketersediaan (yang sudah dihapus otomatis tidak ikut).
     *
     * @return BelongsToMany<ProductVariant, $this>
     */
    public function variants(): BelongsToMany
    {
        return $this->belongsToMany(ProductVariant::class, 'package_variants');
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    /**
     * Isi paket sebagai daftar (satu baris teks = satu butir).
     *
     * @return list<string>
     */
    protected function daftarIsi(): Attribute
    {
        return Attribute::get(fn (): array => array_values(array_filter(
            array_map('trim', preg_split('/\R/', (string) $this->isi) ?: []),
            fn (string $baris) => $baris !== '',
        )));
    }

    protected function hemat(): Attribute
    {
        return Attribute::get(fn (): int => max(0, $this->harga_normal - $this->harga));
    }

    protected function persenHemat(): Attribute
    {
        return Attribute::get(fn (): int => $this->harga_normal > 0 ? (int) round($this->hemat / $this->harga_normal * 100) : 0);
    }

    /**
     * Label pada kartu/modal: badge buatan admin, atau "Hemat Rp 29rb" bila kosong.
     */
    protected function labelBadge(): Attribute
    {
        return Attribute::get(function (): ?string {
            if ($this->badge) {
                return $this->badge;
            }

            return $this->hemat > 0 ? 'Hemat Rp '.($this->hemat % 1000 === 0 ? ($this->hemat / 1000).'rb' : number_format($this->hemat, 0, ',', '.')) : null;
        });
    }

    protected function gambarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->gambar ? Storage::disk('public')->url($this->gambar) : null);
    }

    protected function hargaFormatted(): Attribute
    {
        return Attribute::get(fn (): string => Rupiah::format($this->harga));
    }
}
