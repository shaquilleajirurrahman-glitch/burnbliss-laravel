<?php

namespace App\Http\Requests\Admin;

/**
 * Pesan validasi bersama untuk form tambah & ubah pengguna.
 */
final class UserFormMessages
{
    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal :max karakter.',
            'name.regex' => 'Nama hanya boleh berisi huruf, angka, spasi, titik, &, apostrof, dan tanda hubung.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal :max karakter.',
            'email.regex' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun lain (termasuk akun yang sudah dihapus).',
            'role.required' => 'Pilih peran pengguna.',
            'role.in' => 'Peran tidak valid. Pilih Admin, Koordinator, atau Staf.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'password.min' => 'Kata sandi minimal :min karakter.',
        ];
    }
}
