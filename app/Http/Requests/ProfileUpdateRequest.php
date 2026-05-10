<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ==========================================================================
 * ProfileUpdateRequest - Validasi Update Profil
 * ==========================================================================
 *
 * Form Request ini memvalidasi data saat user mengupdate profil.
 *
 * KENAPA PAKAI FORM REQUEST (bukan validasi di controller)?
 * 1. Single Responsibility: validasi terpisah dari logika bisnis
 * 2. Reusable: bisa dipakai di controller lain jika perlu
 * 3. Testable: bisa di-unit test secara terpisah
 * 4. Clean Controller: controller lebih ringkas dan mudah dibaca
 *
 * Form Request otomatis:
 * - Menjalankan validasi sebelum masuk ke method controller
 * - Redirect kembali dengan error jika validasi gagal
 * - Menyediakan $request->validated() untuk data yang sudah bersih
 */
class ProfileUpdateRequest extends FormRequest
{
    /**
     * Aturan validasi untuk update profil.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Nama wajib diisi, harus string, maksimal 255 karakter
            'name' => ['required', 'string', 'max:255'],

            // Email harus:
            // - required: wajib diisi
            // - string: harus berupa teks
            // - lowercase: otomatis di-lowercase-kan
            // - email: format email valid
            // - max:255: tidak lebih dari 255 karakter
            // - unique: tidak boleh sama dengan email user lain
            //
            // Rule::unique(User::class)->ignore($this->user()->id)
            // Artinya: email harus unik di tabel users, TAPI abaikan email milik
            // user yang sedang login. Tanpa ignore(), user tidak bisa submit form
            // tanpa mengubah email (karena emailnya sendiri dianggap duplikat)
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];
    }
}
