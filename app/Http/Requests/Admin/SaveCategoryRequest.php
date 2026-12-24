<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use App\Support\Aturan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah (POST) & ubah (PUT) kategori. Hak akses dicek middleware can:... (CategoryPolicy).
 */
class SaveCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $nama = trim((string) $this->input('nama'));

        $this->merge([
            'nama' => $nama,
            // Slug otomatis dari nama bila dikosongkan; yang diketik admin tetap dirapikan.
            'slug' => Str::slug((string) $this->input('slug')) ?: Str::slug($nama),
            'tampil_di_menu' => $this->boolean('tampil_di_menu'),
            'aktif' => $this->boolean('aktif'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Category|null $kategori */
        $kategori = $this->route('category');

        return [
            'nama' => ['required', 'string', 'max:60', 'regex:'.Aturan::NAMA_ITEM],
            'slug' => ['required', 'string', 'max:80', 'regex:'.Aturan::SLUG, Rule::unique('categories', 'slug')->ignore($kategori?->id)],
            'urutan' => ['required', 'integer', 'min:1', 'max:999'],
            'tampil_di_menu' => ['boolean'],
            'aktif' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama kategori wajib diisi.',
            'nama.max' => 'Nama kategori maksimal :max karakter.',
            'slug.required' => 'Slug tidak boleh kosong. Isi nama kategori atau slug.',
            'slug.unique' => 'Slug sudah dipakai kategori lain.',
            'urutan.required' => 'Urutan tampil wajib diisi.',
            'urutan.integer' => 'Urutan tampil harus berupa angka.',
            'urutan.min' => 'Urutan tampil minimal 1.',
        ];
    }
}
