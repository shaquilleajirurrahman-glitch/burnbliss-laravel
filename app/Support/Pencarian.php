<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;

/**
 * Pencarian "mengandung kata" yang aman dan sama di MySQL maupun SQLite: karakter % dan _ dari input
 * dianggap huruf biasa. Memakai ESCAPE '!' karena SQLite tidak punya karakter escape bawaan untuk LIKE
 * (di MySQL backslash bawaan, tapi tidak jalan di SQLite).
 */
class Pencarian
{
    /**
     * Bersihkan kata kunci dari kotak pencarian: hanya huruf, angka, spasi, dan @ . _ + & ' / , -.
     * Karakter lain (kutip ganda, titik koma, tanda sama dengan, dst.) dibuang diam-diam, lalu dipotong 50 karakter.
     */
    public static function bersihkan(?string $kata): string
    {
        $bersih = preg_replace('/[^\p{L}\p{N}\s@._+&\'’\/,\-]/u', '', (string) $kata) ?? '';
        $bersih = preg_replace('/\s+/u', ' ', $bersih) ?? '';

        return mb_substr(trim($bersih), 0, 50);
    }

    public static function pola(string $kata): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $kata).'%';
    }

    /**
     * Tambahkan "kolom LIKE pola" sebagai OR pada builder yang diberikan.
     *
     * @param  list<string>  $kolom
     */
    public static function mengandung(Builder $query, array $kolom, string $kata): void
    {
        $pola = self::pola($kata);

        $query->where(function (Builder $where) use ($kolom, $pola) {
            foreach ($kolom as $nama) {
                $where->orWhereRaw("{$nama} like ? escape '!'", [$pola]);
            }
        });
    }
}
