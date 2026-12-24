<?php

namespace App\Http\Requests\Admin;

use App\Support\Aturan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VerifyPaymentRequest extends FormRequest
{
    /**
     * Hak akses dicek middleware can:verifyPayment (OrderPolicy).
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
            'keputusan' => ['required', 'in:terima,tolak'],
            // Alasan penolakan wajib (dikirim ke pelanggan); saat menerima, catatan boleh kosong.
            'catatan' => ['nullable', 'required_if:keputusan,tolak', 'string', 'max:255', Aturan::teks()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'keputusan.required' => 'Pilih terima atau tolak pembayaran.',
            'keputusan.in' => 'Keputusan verifikasi tidak valid.',
            'catatan.required_if' => 'Alasan penolakan wajib diisi.',
            'catatan.max' => 'Catatan maksimal :max karakter.',
        ];
    }

    public function diterima(): bool
    {
        return $this->validated('keputusan') === 'terima';
    }
}
