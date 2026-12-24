<?php

namespace App\Http\Requests\Customer;

use App\Support\Aturan;
use App\Support\NomorHp;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $phone = trim((string) $this->input('phone'));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'phone' => $phone === '' ? null : NomorHp::normalisasi($phone),
        ]);
    }

    /**
     * Email tidak bisa diubah di sini (dipakai untuk masuk).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120', 'regex:'.Aturan::NAMA_ORANG],
            'phone' => ['nullable', 'string', 'regex:/^08[1-9][0-9]{7,11}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.regex' => 'Nama hanya boleh berisi huruf, spasi, titik, apostrof, dan tanda hubung.',
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama minimal 2 karakter.',
            'phone.regex' => 'Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.',
        ];
    }
}
