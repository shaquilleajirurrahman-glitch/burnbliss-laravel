<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * Slide carousel di Beranda. Tampil jika aktif dan tanggal mulai tayangnya sudah tiba; urutan kecil lebih dulu.
 */
#[Fillable(['judul', 'judul_besar', 'deskripsi', 'teks_tombol', 'tautan', 'urutan', 'mulai_tayang', 'aktif', 'gambar'])]
class Banner extends Model
{
    /**
     * Tujuan tautan yang boleh dipilih admin (halaman publik yang ada).
     *
     * @var list<string>
     */
    public const TAUTAN = ['/tentang-kami', '/menu', '/promo', '/lokasi'];

    protected function casts(): array
    {
        return [
            'urutan' => 'integer',
            'mulai_tayang' => 'date:Y-m-d',
            'aktif' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Banner>  $query
     */
    public function scopeTayang(Builder $query): void
    {
        $query->where('aktif', true)->whereDate('mulai_tayang', '<=', now())->orderBy('urutan')->orderBy('id');
    }

    /**
     * Aktif tetapi belum waktunya tayang.
     */
    public function terjadwal(): bool
    {
        return $this->aktif && $this->mulai_tayang->startOfDay()->isFuture();
    }

    protected function gambarUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->gambar ? Storage::disk('public')->url($this->gambar) : null);
    }
}
