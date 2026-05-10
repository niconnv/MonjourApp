<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ==========================================================================
 * UpdateWalletRequest — Validasi Update Wallet
 * ==========================================================================
 *
 * Form Request untuk validasi saat admin mengupdate wallet.
 * Semua field 'sometimes' — hanya field yang dikirim yang divalidasi.
 */
class UpdateWalletRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:7'],
            'icon' => ['nullable', 'string', 'max:50'],
            'type' => ['sometimes', 'required', 'string', Rule::in(['regular', 'savings'])],
            'default_budget' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999999.99'],
            // Saldo awal wallet — kalau dikirim akan di-update (hati-hati, ini
            // mempengaruhi perhitungan saldo kumulatif). Tidak boleh negatif.
            'initial_balance' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:99999999999.99'],
            'savings_target' => ['nullable', 'numeric', 'min:0', 'max:99999999999.99'],
            'alert_threshold' => ['nullable', 'integer', 'min:1', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama dompet wajib diisi.',
            'type.in' => 'Tipe dompet harus regular atau savings.',
            'default_budget.numeric' => 'Budget harus berupa angka.',
            'default_budget.min' => 'Budget tidak boleh negatif.',
            'initial_balance.min' => 'Saldo awal tidak boleh negatif.',
            'initial_balance.numeric' => 'Saldo awal harus berupa angka.',
        ];
    }
}
