<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Menolak teks bebas (deskripsi, alamat, catatan, dst.) yang berisi karakter kontrol, tanda < > ` \
 * atau pola khas serangan SQL injection (UNION SELECT, "; DROP", ' OR 1=1, komentar "--", SLEEP(), dll).
 *
 * Ini LAPISAN TAMBAHAN. Perlindungan utamanya tetap query berparameter (Eloquent/binding) yang dipakai
 * di seluruh aplikasi, sehingga input tidak pernah disambung ke teks SQL. Pola dibuat cukup sempit agar
 * kalimat biasa ("Pilih satu dari beberapa varian", "Rock 'n' roll", "Rp 50.000") tetap lolos.
 */
class TanpaInjeksi implements ValidationRule
{
    /** @var list<string> */
    private const POLA = [
        '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/',                              // karakter kontrol
        '/[<>`\\\\]/',                                                      // < > ` \
        '/\bunion\b[\s\/*()]+(all\b[\s\/*()]+)?select\b/i',                // UNION SELECT
        '/;\s*(drop|alter|truncate|delete|insert|update|select|create|exec|grant|shutdown)\b/i', // ; DROP ...
        '/[\'"]\s*(or|and|xor)\b\s*[\'"(\w]/i',                            // ' OR 'x'='x
        '/\b(or|and)\b\s+\d+\s*=\s*\d+/i',                                 // OR 1=1
        '/--\s*$/m',                                                        // komentar SQL di akhir baris
        '/\/\*.*?\*\//s',                                                   // komentar blok /* */
        '/\b(sleep|benchmark|pg_sleep|load_file|extractvalue|updatexml)\s*\(/i',
        '/\bwaitfor\s+delay\b/i',
        '/\b(information_schema|sqlite_master|sqlite_schema)\b/i',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        foreach (self::POLA as $pola) {
            if (preg_match($pola, $value) === 1) {
                $fail('Isi :attribute mengandung karakter atau pola yang tidak diizinkan.');

                return;
            }
        }
    }
}
