<?php

namespace App\Http\Requests\Customer;

use App\Support\Aturan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120', 'regex:'.Aturan::NAMA_ORANG],
            'email' => ['required', 'string', 'email', 'max:255', 'regex:'.Aturan::EMAIL, 'unique:customers,email'],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'setuju' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Nama hanya boleh berisi huruf, spasi, titik, apostrof, dan tanda hubung.',
            'email.regex' => 'Format email tidak valid.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama minimal 2 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar. Silakan masuk atau gunakan email lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter dan mengandung huruf serta angka.',
            'password.letters' => 'Password minimal 8 karakter dan mengandung huruf serta angka.',
            'password.numbers' => 'Password minimal 8 karakter dan mengandung huruf serta angka.',
            'setuju.accepted' => 'Kamu perlu menyetujui Syarat & Ketentuan dan Kebijakan Privasi.',
        ];
    }
}
