<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ==========================================================================
 * UpdateProfileRequest — Validasi Update Profil User
 * ==========================================================================
 *
 * Form Request untuk validasi data saat user mengupdate profil.
 * Semua field opsional — user bisa update satu field saja tanpa kirim semua.
 *
 * KENAPA PAKAI FORM REQUEST (bukan validasi di controller)?
 * 1. Single Responsibility: controller fokus logic bisnis, request fokus validasi
 * 2. Reusable: bisa dipakai di controller lain jika perlu
 * 3. Clean code: controller jadi lebih pendek dan rapi
 * 4. Scramble bisa membaca validasi dari Form Request untuk dokumentasi
 */
class UpdateProfileRequest extends FormRequest
{
    /**
     * User boleh mengakses endpoint ini selama sudah login.
     * Pengecekan auth sudah di-handle oleh middleware auth:api.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi untuk update profil.
     * Semua field 'sometimes' = hanya divalidasi jika dikirim.
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes', 'required', 'string', 'lowercase', 'email', 'max:255',
                // Email harus unik, KECUALI email milik user yang sedang login
                Rule::unique('users')->ignore($this->user()->id),
            ],
            'timezone' => ['sometimes', 'required', 'string', 'timezone'],
            'locale' => ['sometimes', 'required', 'string', Rule::in(['id', 'en'])],
            'theme' => ['sometimes', 'required', 'string', Rule::in(['light', 'dark'])],
        ];
    }

    /**
     * Pesan error kustom dalam bahasa Indonesia.
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan oleh akun lain.',
            'timezone.timezone' => 'Timezone tidak valid.',
            'locale.in' => 'Bahasa harus id (Indonesia) atau en (English).',
            'theme.in' => 'Tema harus light atau dark.',
        ];
    }
}
