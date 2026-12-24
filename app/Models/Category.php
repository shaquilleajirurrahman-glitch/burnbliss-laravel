<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kategori menu (Cheesecake, Pastry, Minuman). Kategori yang masih punya produk tidak bisa dihapus,
 * hanya dinonaktifkan.
 */
#[Fillable(['nama', 'slug', 'urutan', 'tampil_di_menu', 'aktif'])]
class Category extends Model
{
    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'tampil_di_menu' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
