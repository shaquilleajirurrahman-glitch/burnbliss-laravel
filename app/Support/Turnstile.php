<?php

namespace App\Support;

use App\Rules\TurnstileToken;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cloudflare Turnstile: satu tempat untuk konfigurasi, verifikasi token ke API siteverify, dan
 * aturan validasi yang dipakai bersama oleh semua form (Checkout, Login, Lacak Pesanan).
 *
 * Pemakaian di FormRequest (kolom token HARUS terakhir pada rules()):
 *     return [..., Turnstile::FIELD => Turnstile::rules($this->ip())];
 *     // messages(): array_merge([...], Turnstile::messages())
 *
 * Aturan "aktif": jika TURNSTILE_SECRET_KEY terisi, verifikasi dijalankan. Jika kosong, verifikasi
 * dilewati HANYA di luar production (development/test); di production kunci kosong = selalu gagal,
 * sehingga lupa mengisi kunci tidak membuka form tanpa captcha.
 */
class Turnstile
{
    /** Nama field yang dikirim otomatis oleh widget Turnstile. */
    public const FIELD = 'cf-turnstile-response';

    public const PESAN_GAGAL = 'Verifikasi keamanan gagal. Muat ulang halaman, lalu coba lagi.';

    public const PESAN_WAJIB = 'Selesaikan verifikasi keamanan terlebih dulu.';

    public static function aktif(): bool
    {
        return filled(config('services.turnstile.secret_key')) || app()->isProduction();
    }

    public static function siteKey(): ?string
    {
        return config('services.turnstile.site_key') ?: null;
    }

    /**
     * Aturan validasi untuk field token. Tidak aktif (dev/test tanpa secret key) -> boleh kosong.
     *
     * @return array<int, mixed>
     */
    public static function rules(?string $ip = null): array
    {
        return self::aktif()
            ? ['required', 'string', 'max:2048', new TurnstileToken($ip)]
            : ['nullable'];
    }

    /**
     * Pesan validasi khusus (gabungkan ke messages() milik FormRequest).
     *
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            self::FIELD.'.required' => self::PESAN_WAJIB,
            self::FIELD.'.string' => self::PESAN_GAGAL,
            self::FIELD.'.max' => self::PESAN_GAGAL,
        ];
    }

    public static function verifikasi(?string $token, ?string $ip = null): bool
    {
        $secret = config('services.turnstile.secret_key');

        if (blank($secret) || blank($token)) {
            return false;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post(config('services.turnstile.verify_url'), array_filter([
                    'secret' => $secret,
                    'response' => $token,
                    'remoteip' => $ip,
                ]));
        } catch (ConnectionException $e) {
            Log::warning('Turnstile: gagal menghubungi Cloudflare', ['error' => $e->getMessage()]);

            return false;
        }

        return $response->successful() && $response->json('success') === true;
    }
}
