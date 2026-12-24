<?php

namespace App\Http\Requests\Admin;

use App\Models\Banner;
use App\Support\Aturan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi tambah (POST) & ubah (PUT) banner Beranda. Hak akses dicek middleware can:... (BannerPolicy).
 */
class SaveBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'judul' => trim((string) $this->input('judul')),
            'judul_besar' => trim((string) $this->input('judul_besar')) ?: null,
            'deskripsi' => trim((string) $this->input('deskripsi')) ?: null,
            'teks_tombol' => trim((string) $this->input('teks_tombol')),
            'aktif' => $this->boolean('aktif'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $ubah = $this->route('banner') instanceof Banner;

        return [
            'judul' => ['required', 'string', 'max:60', 'regex:'.Aturan::NAMA_ITEM],
            'judul_besar' => ['nullable', 'string', 'max:100', 'regex:'.Aturan::NAMA_ITEM],
            'deskripsi' => ['nullable', 'string', 'max:255', Aturan::teks()],
            'teks_tombol' => ['required', 'string', 'max:40', 'regex:'.Aturan::NAMA_ITEM],
            'tautan' => ['required', Rule::in(Banner::TAUTAN)],
            'urutan' => ['required', 'integer', 'min:1', 'max:999'],
            'mulai_tayang' => ['required', 'date_format:Y-m-d'],
            'aktif' => ['boolean'],
            // Gambar wajib saat banner baru; saat ubah boleh tidak diganti.
            'gambar' => [$ubah ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'judul.required' => 'Judul banner wajib diisi.',
            'judul.max' => 'Judul banner maksimal :max karakter.',
            'judul_besar.max' => 'Judul besar maksimal :max karakter.',
            'deskripsi.max' => 'Deskripsi maksimal :max karakter.',
            'teks_tombol.required' => 'Teks tombol wajib diisi.',
            'teks_tombol.max' => 'Teks tombol maksimal :max karakter.',
            'tautan.required' => 'Pilih tautan tujuan tombol.',
            'tautan.in' => 'Tautan tidak valid. Pilih dari daftar.',
            'urutan.required' => 'Urutan tampil wajib diisi.',
            'urutan.integer' => 'Urutan tampil harus berupa angka.',
            'urutan.min' => 'Urutan tampil minimal 1.',
            'mulai_tayang.required' => 'Tanggal mulai tayang wajib diisi.',
            'mulai_tayang.date_format' => 'Format tanggal tidak valid.',
            'gambar.required' => 'Gambar banner wajib diunggah.',
            'gambar.image' => 'Gambar banner harus berupa gambar.',
            'gambar.mimes' => 'Gambar banner harus JPG, PNG, atau WebP.',
            'gambar.max' => 'Ukuran gambar banner maksimal 2 MB.',
        ];
    }
}
