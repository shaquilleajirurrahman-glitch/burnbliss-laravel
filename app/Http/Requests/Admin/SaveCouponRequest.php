<?php

namespace App\Http\Requests\Admin;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah (POST) & ubah (PUT) kupon. Hak akses dicek middleware can:... (CouponPolicy).
 */
class SaveCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode' => mb_strtoupper(trim((string) $this->input('kode'))),
            'aktif' => $this->input('aktif') === '1' || $this->input('aktif') === 1 || $this->input('aktif') === true,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Coupon|null $kupon */
        $kupon = $this->route('coupon');

        return [
            // Unik termasuk kupon yang sudah dihapus: kodenya tetap tercatat di pesanan lama.
            'kode' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9]+$/', Rule::unique('coupons', 'kode')->ignore($kupon?->id)],
            'jenis' => ['required', Rule::in(array_column(CouponType::cases(), 'value'))],
            'nilai' => ['required', 'integer', 'min:1', 'max:'.($this->input('jenis') === CouponType::Persen->value ? 100 : 10000000)],
            'min_belanja' => ['required', 'integer', 'min:0', 'max:10000000'],
            // Kupon baru tidak boleh langsung kedaluwarsa; kupon lama boleh disimpan walau tanggalnya sudah lewat.
            'berlaku_sampai' => ['required', 'date_format:Y-m-d', $kupon ? 'after_or_equal:2000-01-01' : 'after_or_equal:today'],
            'batas_pemakaian' => ['required', 'integer', 'min:0', 'max:1000000'],
            'aktif' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode kupon wajib diisi.',
            'kode.regex' => 'Kode kupon hanya boleh huruf dan angka, tanpa spasi.',
            'kode.unique' => 'Kode kupon sudah dipakai.',
            'jenis.required' => 'Pilih jenis diskon.',
            'nilai.required' => 'Nilai diskon wajib diisi.',
            'nilai.integer' => 'Nilai diskon harus berupa angka.',
            'nilai.min' => 'Nilai diskon minimal 1.',
            'nilai.max' => 'Nilai diskon persen maksimal 100.',
            'min_belanja.required' => 'Min. belanja wajib diisi (isi 0 jika tanpa minimum).',
            'berlaku_sampai.required' => 'Tanggal berlaku wajib diisi.',
            'berlaku_sampai.date_format' => 'Format tanggal tidak valid.',
            'berlaku_sampai.after_or_equal' => 'Tanggal berlaku tidak boleh sebelum hari ini.',
            'batas_pemakaian.required' => 'Batas pemakaian wajib diisi (isi 0 jika tanpa batas).',
        ];
    }
}
