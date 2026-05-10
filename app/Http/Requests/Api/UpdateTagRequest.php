<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ==========================================================================
 * UpdateTagRequest — Validasi Update Tag
 * ==========================================================================
 *
 * Form Request untuk validasi saat mengubah nama/warna tag.
 * Nama tag yang diubah tetap harus unik dalam keluarga
 * (kecuali nama lamanya sendiri — itu boleh).
 */
class UpdateTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $familyId = $this->user()->familyMember?->family_id;
        // Ambil id tag dari route parameter untuk di-ignore saat cek unique
        $tagId = $this->route('id');

        return [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                Rule::unique('tags', 'name')
                    ->where('family_id', $familyId)
                    ->ignore($tagId),
            ],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama tag wajib diisi.',
            'name.max' => 'Nama tag maksimal 50 karakter.',
            'name.unique' => 'Tag dengan nama tersebut sudah ada di keluargamu.',
            'color.regex' => 'Warna harus format hex (contoh: #FF5733).',
        ];
    }
}
