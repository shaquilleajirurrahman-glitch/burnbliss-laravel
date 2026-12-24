<?php

namespace App\Http\Requests\Admin;

use App\Models\DailyQuota;
use App\Models\ProductVariant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreDailyQuotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dibatasi route middleware + DailyQuotaPolicy
    }

    public function rules(): array
    {
        $idVarian = ProductVariant::pluck('id')->map(fn (int $id) => (string) $id)->all();

        return [
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            // "semua" = semua varian aktif sekaligus (hanya yang belum punya kuota pada tanggal itu).
            'product_variant_id' => ['required', Rule::in(['semua', ...$idVarian])],
            'kuota_maksimal' => ['required', 'integer', 'min:1', 'max:1000'],
        ];
    }

    /**
     * Satu varian hanya boleh punya satu kuota per tanggal.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $pilihan = $this->input('product_variant_id');
                $ids = $pilihan === 'semua' ? ProductVariant::pluck('id') : collect([(int) $pilihan]);
                $sudahAda = DailyQuota::where('tanggal', $this->input('tanggal'))
                    ->whereIn('product_variant_id', $ids)
                    ->count();

                if ($sudahAda === $ids->count()) {
                    $validator->errors()->add('product_variant_id', $pilihan === 'semua'
                        ? 'Semua varian sudah punya kuota untuk tanggal ini. Ubah nilainya di tabel.'
                        : 'Kuota varian ini untuk tanggal tersebut sudah diatur. Ubah nilainya di tabel.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal.required' => 'Pilih tanggal.',
            'tanggal.date_format' => 'Format tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Kuota hanya bisa diatur untuk hari ini atau tanggal mendatang.',
            'product_variant_id.required' => 'Pilih varian.',
            'product_variant_id.in' => 'Varian tidak valid.',
            'kuota_maksimal.required' => 'Kuota wajib diisi.',
            'kuota_maksimal.integer' => 'Kuota harus berupa angka.',
            'kuota_maksimal.min' => 'Kuota minimal :min pcs.',
            'kuota_maksimal.max' => 'Kuota maksimal :max pcs per varian per hari.',
        ];
    }
}
