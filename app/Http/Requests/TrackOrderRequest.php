<?php

namespace App\Http\Requests;

use App\Support\Aturan;
use App\Support\NomorHp;
use App\Support\Turnstile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TrackOrderRequest extends FormRequest
{
    /**
     * Halaman lacak terbuka untuk tamu.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode' => mb_strtoupper(trim((string) $this->input('kode'))),
            'nomor_hp' => NomorHp::normalisasi((string) $this->input('nomor_hp')),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:20', 'regex:'.Aturan::KODE_PESANAN],
            'nomor_hp' => ['required', 'string', 'max:20', 'regex:'.Aturan::NOMOR_HP_BEBAS],
            // Token Turnstile: kolom terakhir (token sekali pakai; dicek jika kode & nomor HP sudah valid).
            Turnstile::FIELD => Turnstile::rules($this->ip()),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.regex' => 'Kode pesanan hanya boleh berisi huruf, angka, dan tanda hubung.',
            'nomor_hp.regex' => 'Nomor HP tidak valid.',
            'kode.required' => 'Masukkan kode pesanan.',
            'kode.max' => 'Kode pesanan tidak valid.',
            'nomor_hp.required' => 'Masukkan nomor HP yang dipakai saat memesan.',
            'nomor_hp.max' => 'Nomor HP tidak valid.',
            ...Turnstile::messages(),
        ];
    }
}
