<?php

namespace App\Http\Requests\Auth;

use App\Support\Turnstile;
use App\Support\Aturan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255', 'regex:'.Aturan::EMAIL],
            'password' => ['required', 'string'],
            // Token Turnstile: kolom terakhir agar baru dicek ke Cloudflare jika email & password valid.
            Turnstile::FIELD => Turnstile::rules($this->ip()),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.regex' => 'Format email tidak valid.',
            'email.max' => 'Email terlalu panjang.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
            ...Turnstile::messages(),
        ];
    }
}
