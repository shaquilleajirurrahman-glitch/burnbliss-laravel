<?php

namespace App\Http\Requests;

use App\Models\Package;
use App\Services\CartService;
use App\Support\PreOrder;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

/**
 * Validasi untuk POST /cart/paket/add, /cart/paket/update, dan /cart/paket/remove.
 */
class PackageItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'paket_id' => ['required', 'integer', 'min:1'],
            'tanggal_ambil' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:'.PreOrder::tanggalMin()->toDateString(), 'before_or_equal:'.PreOrder::tanggalMaks()->toDateString()],
            'jumlah' => [
                $this->routeIs('cart.paket.update') ? 'required' : 'sometimes',
                'integer',
                'min:1',
                'max:'.CartService::MAKS_PER_ITEM,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'paket_id.required' => 'Paket belum dipilih.',
            'paket_id.integer' => 'Paket tidak valid.',
            'tanggal_ambil.date_format' => 'Format tanggal tidak valid.',
            'tanggal_ambil.after_or_equal' => 'Tanggal ambil paling cepat besok.',
            'tanggal_ambil.before_or_equal' => 'Tanggal ambil paling lambat 14 hari lagi.',
            'jumlah.required' => 'Jumlah wajib diisi.',
            'jumlah.integer' => 'Jumlah harus berupa angka.',
            'jumlah.min' => 'Jumlah minimal :min.',
            'jumlah.max' => 'Jumlah maksimal :max per paket.',
        ];
    }

    /**
     * Paket yang aktif dan belum dihapus.
     *
     * @throws ValidationException
     */
    public function paket(): Package
    {
        $paket = Package::aktif()->find($this->integer('paket_id'));

        if (! $paket) {
            throw ValidationException::withMessages([
                'paket_id' => 'Paket tidak ditemukan atau sudah tidak dijual.',
            ]);
        }

        return $paket;
    }
}
