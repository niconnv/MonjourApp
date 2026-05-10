<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ==========================================================================
 * StoreTagRequest — Validasi Buat Tag Baru
 * ==========================================================================
 *
 * Form Request untuk validasi saat membuat tag (label transaksi).
 *
 * ATURAN:
 * - name harus unik dalam satu keluarga
 * - name bebas format (user boleh kasih "belanja online", "#darurat", dll)
 * - color opsional, format hex (contoh: #FF5733)
 */
class StoreTagRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Ambil family_id user yang sedang login untuk cek unique per-family
        $familyId = $this->user()->familyMember?->family_id;

        return [
            'name' => [
                'required',
                'string',
                'max:50',
                // unique per keluarga: (family_id, name) tidak boleh duplikat
                Rule::unique('tags', 'name')->where('family_id', $familyId),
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
