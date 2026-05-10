<?php

namespace App\Http\Requests\Api;

use App\Models\Wallet;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * ==========================================================================
 * UpdateTransferRequest — Validasi Edit Transfer Antar Wallet
 * ==========================================================================
 *
 * Form Request untuk endpoint PATCH /api/v1/transfers/{groupId}.
 * Mengizinkan edit field: amount, description, note, transaction_date.
 *
 * KENAPA from_wallet_id / to_wallet_id TIDAK BOLEH DIUBAH?
 * - Jika wallet asal/tujuan diganti, saldo wallet lama perlu "dikembalikan"
 *   dan saldo wallet baru dikurangi/ditambah. Logikanya mirip delete lalu
 *   create ulang. Untuk kesederhanaan UX, user disarankan hapus lalu buat
 *   transfer baru jika mau ganti wallet. Ini juga mengurangi potensi bug.
 * - Jika nanti butuh fitur ganti wallet, bisa ditambah di fase berikutnya.
 *
 * FIELD YANG BISA DIUBAH:
 * - amount           : Jumlah baru > 0 (wajib, numeric)
 * - description      : Keterangan singkat (wajib)
 * - note             : Catatan detail (opsional)
 * - transaction_date : Tanggal transfer (opsional)
 */
class UpdateTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999999.99'],
            'description' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'transaction_date' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Jumlah wajib diisi.',
            'amount.min' => 'Jumlah harus lebih dari 0.',
            'amount.numeric' => 'Jumlah harus berupa angka.',
            'description.required' => 'Keterangan wajib diisi.',
            'description.max' => 'Keterangan maksimal 255 karakter.',
            'note.max' => 'Catatan maksimal 2000 karakter.',
            'transaction_date.before_or_equal' => 'Tanggal transfer tidak boleh di masa depan.',
        ];
    }
}
