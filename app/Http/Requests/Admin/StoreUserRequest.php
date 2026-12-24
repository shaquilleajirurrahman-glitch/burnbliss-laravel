<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Support\Aturan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    /**
     * Hak akses dicek middleware can:... (UserPolicy).
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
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
            'name' => ['required', 'string', 'max:255', 'regex:'.Aturan::NAMA_AKUN],
            // Unik termasuk akun yang sudah dihapus (soft delete) — barisnya masih ada untuk audit.
            'email' => ['required', 'string', 'email', 'max:255', 'regex:'.Aturan::EMAIL, Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(array_column(UserRole::cases(), 'value'))],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return UserFormMessages::all();
    }
}
