<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'product_variant_id', 'package_id', 'jumlah', 'harga_satuan', 'subtotal'])]
class OrderItem extends Model
{
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_satuan' => 'integer',
            'subtotal' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Tetap memuat varian yang sudah di-soft-delete agar riwayat pesanan utuh.
     *
     * @return BelongsTo<ProductVariant, $this>
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class)->withTrashed();
    }

    /**
     * Paket bundling yang dipesan (kosong untuk item produk biasa). Soft delete tetap terbaca.
     *
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class)->withTrashed();
    }

    public function adalahPaket(): bool
    {
        return $this->package_id !== null;
    }

    /**
     * Nama untuk tampilan: nama paket, atau nama produk untuk item varian.
     */
    protected function namaProduk(): Attribute
    {
        return Attribute::get(fn (): string => $this->adalahPaket()
            ? $this->package->nama
            : ($this->productVariant->product?->nama ?? $this->productVariant->nama_varian));
    }

    /**
     * Keterangan kedua: nama varian, atau "Paket bundling" untuk paket.
     */
    protected function namaVarian(): Attribute
    {
        return Attribute::get(fn (): string => $this->adalahPaket() ? 'Paket bundling' : $this->productVariant->nama_varian);
    }

    /**
     * Satu label ringkas (laporan/CSV): nama varian, atau "Paket: nama".
     */
    protected function labelItem(): Attribute
    {
        return Attribute::get(fn (): string => $this->adalahPaket() ? 'Paket: '.$this->package->nama : $this->productVariant->nama_varian);
    }

    protected function gambarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->adalahPaket() ? $this->package->gambar_url : $this->productVariant->gambar_url);
    }
}
