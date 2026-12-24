<?php

namespace App\Rules;

use App\Support\Turnstile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\ValidatorAwareRule;
use Illuminate\Validation\Validator;

/**
 * Rule Laravel untuk token widget Cloudflare Turnstile (field "cf-turnstile-response").
 * Dipakai bersama oleh Checkout, Login, dan Lacak Pesanan lewat Turnstile::rules().
 *
 * Token Turnstile sekali pakai, jadi rule ini baru memanggil Cloudflare jika semua kolom lain
 * sudah valid (letakkan kolom token di urutan TERAKHIR pada rules()): salah ketik di form tidak
 * menghabiskan token dan tidak membuang satu panggilan API.
 */
class TurnstileToken implements ValidationRule, ValidatorAwareRule
{
    private Validator $validator;

    public function __construct(private ?string $ip = null) {}

    public function setValidator(Validator $validator): static
    {
        $this->validator = $validator;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->validator->errors()->isNotEmpty()) {
            return;
        }

        if (! Turnstile::verifikasi(is_string($value) ? $value : null, $this->ip)) {
            $fail(Turnstile::PESAN_GAGAL);
        }
    }
}
