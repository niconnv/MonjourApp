<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * ==========================================================================
 * ChangePasswordRequest — Validasi Ubah Password
 * ==========================================================================
 *
 * Form Request untuk validasi saat user mengubah password.
 * Membutuhkan password lama (current_password) sebagai konfirmasi keamanan,
 * serta password baru dan konfirmasinya.
 */
class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Password lama — harus cocok dengan password yang tersimpan
            'current_password' => ['required', 'string', 'current_password:api'],
            // Password baru — harus dikonfirmasi (ada field password_confirmation)
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Password lama wajib diisi.',
            'current_password.current_password' => 'Password lama tidak cocok.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ];
    }
}
