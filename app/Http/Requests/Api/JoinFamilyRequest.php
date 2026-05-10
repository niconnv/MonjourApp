<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ==========================================================================
 * JoinFamilyRequest — Validasi Join Keluarga via Kode Invite
 * ==========================================================================
 *
 * Form Request untuk validasi saat user ingin bergabung
 * ke keluarga menggunakan invite code 6 karakter.
 */
class JoinFamilyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'invite_code' => ['required', 'string', 'size:6'],
        ];
    }

    public function messages(): array
    {
        return [
            'invite_code.required' => 'Kode invite wajib diisi.',
            'invite_code.size' => 'Kode invite harus 6 karakter.',
        ];
    }
}
