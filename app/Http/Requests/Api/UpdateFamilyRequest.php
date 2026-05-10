<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * ==========================================================================
 * UpdateFamilyRequest — Validasi Update Nama Keluarga
 * ==========================================================================
 *
 * Form Request untuk validasi saat admin mengupdate nama keluarga.
 */
class UpdateFamilyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama keluarga wajib diisi.',
            'name.max' => 'Nama keluarga maksimal 255 karakter.',
        ];
    }
}
