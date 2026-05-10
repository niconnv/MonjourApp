<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ==========================================================================
 * StoreWalletRequest — Validasi Buat Wallet Baru
 * ==========================================================================
 *
 * Form Request untuk validasi saat admin membuat wallet/dompet baru.
 *
 * FIELD:
 * - name           : Nama wallet (wajib, unik per keluarga)
 * - color          : Warna hex untuk identifikasi visual (opsional)
 * - icon           : Nama ikon PrimeIcons (opsional)
 * - type           : regular (pengeluaran) atau savings (tabungan)
 * - default_budget : Budget bulanan default (wajib untuk regular)
 * - savings_target : Target tabungan (opsional, hanya untuk savings)
 * - alert_threshold: Persentase budget untuk trigger alert (default 80%)
 * - description    : Deskripsi wallet (opsional)
 */
class StoreWalletRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'max:7'], // Format: #FF5733
            'icon' => ['nullable', 'string', 'max:50'],
            'type' => ['required', 'string', Rule::in(['regular', 'savings'])],
            'default_budget' => ['required', 'numeric', 'min:0', 'max:99999999999.99'],
            // Saldo awal wallet — opsional, default 0. Tidak boleh negatif
            // karena saldo wallet dijaga agar selalu >= 0 (mirip rekening bank).
            'initial_balance' => ['nullable', 'numeric', 'min:0', 'max:99999999999.99'],
            'savings_target' => ['nullable', 'numeric', 'min:0', 'max:99999999999.99'],
            'alert_threshold' => ['nullable', 'integer', 'min:1', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama dompet wajib diisi.',
            'type.required' => 'Tipe dompet wajib dipilih.',
            'type.in' => 'Tipe dompet harus regular atau savings.',
            'default_budget.required' => 'Budget bulanan wajib diisi.',
            'default_budget.numeric' => 'Budget harus berupa angka.',
            'default_budget.min' => 'Budget tidak boleh negatif.',
            'initial_balance.min' => 'Saldo awal tidak boleh negatif.',
            'initial_balance.numeric' => 'Saldo awal harus berupa angka.',
            'alert_threshold.min' => 'Threshold alert minimal 1%.',
            'alert_threshold.max' => 'Threshold alert maksimal 100%.',
        ];
    }
}
