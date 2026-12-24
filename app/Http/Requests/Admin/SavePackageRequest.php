<?php

namespace App\Http\Requests\Admin;

use App\Support\Aturan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah (POST) & ubah (PUT) paket bundling. Hak akses dicek middleware can:... (PackagePolicy).
 */
class SavePackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nama' => trim((string) $this->input('nama')),
            'isi' => trim((string) $this->input('isi')),
            'badge' => trim((string) $this->input('badge')) ?: null,
            'aktif' => $this->input('aktif') === '1' || $this->input('aktif') === 1 || $this->input('aktif') === true,
            'variant_ids' => array_values(array_unique((array) $this->input('variant_ids', []))),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $ubah = $this->route('package') !== null;

        return [
            'nama' => ['required', 'string', 'max:120', 'regex:'.Aturan::NAMA_ITEM],
            'deskripsi' => ['nullable', 'string', 'max:2000', Aturan::teks()],
            'isi' => ['required', 'string', 'max:1000', Aturan::teks()],
            'harga' => ['required', 'integer', 'min:1', 'max:10000000'],
            'harga_normal' => ['required', 'integer', 'min:1', 'max:10000000', 'gte:harga'],
            'badge' => ['nullable', 'string', 'max:30', 'regex:'.Aturan::NAMA_ITEM],
            'aktif' => ['boolean'],
            // Varian penentu ketersediaan (opsional); hanya varian yang belum dihapus.
            'variant_ids' => ['array', 'max:50'],
            'variant_ids.*' => ['integer', Rule::exists('product_variants', 'id')->whereNull('deleted_at')],
            // Foto wajib saat paket baru; saat ubah boleh tidak diganti.
            'gambar' => [$ubah ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama paket wajib diisi.',
            'nama.max' => 'Nama paket maksimal :max karakter.',
            'isi.required' => 'Isi paket wajib diisi.',
            'isi.max' => 'Isi paket maksimal :max karakter.',
            'harga.required' => 'Harga paket wajib diisi.',
            'harga.integer' => 'Harga paket harus berupa angka.',
            'harga.min' => 'Harga paket harus lebih dari 0.',
            'harga_normal.required' => 'Harga normal (jumlah harga satuan) wajib diisi.',
            'harga_normal.integer' => 'Harga normal harus berupa angka.',
            'harga_normal.gte' => 'Harga normal tidak boleh lebih kecil dari harga paket.',
            'variant_ids.*.exists' => 'Varian penentu yang dipilih tidak ditemukan.',
            'variant_ids.*.integer' => 'Varian penentu tidak valid.',
            'gambar.required' => 'Foto paket wajib diunggah.',
            'gambar.image' => 'Foto paket harus berupa gambar.',
            'gambar.mimes' => 'Foto paket harus JPG, PNG, atau WebP.',
            'gambar.max' => 'Ukuran foto paket maksimal 2 MB.',
        ];
    }
}
