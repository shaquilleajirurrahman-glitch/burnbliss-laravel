<?php

namespace App\Support;

use App\Rules\TanpaInjeksi;

/**
 * Pola validasi (regex) yang dipakai bersama oleh semua form. Daftar putih (hanya karakter yang wajar) untuk
 * nama, kode, nomor HP, email, dan slug; TanpaInjeksi untuk teks bebas.
 *
 * Catatan keamanan: pencegahan SQL injection yang sebenarnya adalah query berparameter. Regex ini lapisan
 * tambahan sekaligus validasi format, jadi tidak boleh dijadikan alasan untuk menyambung input ke SQL mentah.
 */
class Aturan
{
    /** Nama orang: huruf (termasuk aksen), spasi, titik, apostrof, tanda hubung. */
    public const NAMA_ORANG = '/^[\p{L}\p{M}][\p{L}\p{M} .\'’\-]*$/u';

    /** Nama akun internal: seperti nama orang, tambah angka dan &, mis. "Admin Burn & Bliss". */
    public const NAMA_AKUN = '/^[\p{L}\p{M}][\p{L}\p{M}\p{N} .&\'’\-]*$/u';

    /** Nama produk/varian/paket/kategori/judul: huruf, angka, spasi, dan & . , \' : ! ? ( ) / + % · -. */
    public const NAMA_ITEM = '/^[\p{L}\p{N}][\p{L}\p{N}\p{M} &.,\'’:!?()\/+%·\-]*$/u';

    public const EMAIL = '/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9\-]+(\.[A-Za-z0-9\-]+)*\.[A-Za-z]{2,}$/';

    /** Kode pesanan seperti BNB-2026-K7QX9M. */
    public const KODE_PESANAN = '/^[A-Za-z0-9\-]{1,20}$/';

    /** Nomor HP yang diketik bebas (08..., +62..., spasi, strip, kurung); dinormalisasi lagi oleh NomorHp. */
    public const NOMOR_HP_BEBAS = '/^[0-9+\s\-()]{6,20}$/';

    public const SLUG = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /** Kode kupon yang diketik pelanggan (huruf/angka saja). */
    public const KODE_KUPON = '/^[A-Za-z0-9]+$/';

    /** Token reset password (hex acak dari Laravel). */
    public const TOKEN = '/^[A-Za-z0-9]{20,100}$/';

    public static function teks(): TanpaInjeksi
    {
        return new TanpaInjeksi;
    }
}
