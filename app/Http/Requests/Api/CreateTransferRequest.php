<?php

namespace App\Http\Requests\Api;

use App\Models\Wallet;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * ==========================================================================
 * CreateTransferRequest — Validasi Transfer Antar Wallet
 * ==========================================================================
 *
 * Form Request untuk endpoint POST /api/v1/transfers.
 * Memindahkan uang dari Wallet A (from_wallet_id) ke Wallet B (to_wallet_id).
 *
 * FIELD:
 * - from_wallet_id   : UUID wallet asal (wajib, milik keluarga user)
 * - to_wallet_id     : UUID wallet tujuan (wajib, milik keluarga user, beda dari from)
 * - amount           : Jumlah uang > 0 (wajib)
 * - description      : Keterangan singkat (wajib) contoh "Alokasi budget makan"
 * - note             : Catatan detail (opsional)
 * - transaction_date : Tanggal transfer, default hari ini (opsional)
 *
 * CUSTOM VALIDATION:
 * - Kedua wallet harus milik keluarga user (mencegah cross-family transfer).
 * - from_wallet_id ≠ to_wallet_id (mencegah transfer ke diri sendiri yang tidak ada gunanya).
 */
class CreateTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from_wallet_id' => ['required', 'string', 'exists:wallets,id', 'different:to_wallet_id'],
            'to_wallet_id' => ['required', 'string', 'exists:wallets,id'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999999.99'],
            'description' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'transaction_date' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'from_wallet_id.required' => 'Dompet asal wajib dipilih.',
            'from_wallet_id.exists' => 'Dompet asal tidak ditemukan.',
            'from_wallet_id.different' => 'Dompet asal dan tujuan tidak boleh sama.',
            'to_wallet_id.required' => 'Dompet tujuan wajib dipilih.',
            'to_wallet_id.exists' => 'Dompet tujuan tidak ditemukan.',
            'amount.required' => 'Jumlah wajib diisi.',
            'amount.min' => 'Jumlah harus lebih dari 0.',
            'description.required' => 'Keterangan wajib diisi.',
            'description.max' => 'Keterangan maksimal 255 karakter.',
            'note.max' => 'Catatan maksimal 2000 karakter.',
            'transaction_date.before_or_equal' => 'Tanggal transfer tidak boleh di masa depan.',
        ];
    }

    /**
     * Validasi tambahan: pastikan kedua wallet milik keluarga user.
     * Tanpa ini, user bisa saja transfer ke wallet keluarga lain (security hole).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $familyId = $this->user()->familyMember?->family_id;
            if (! $familyId) {
                return;
            }

            $walletIds = array_filter([$this->from_wallet_id, $this->to_wallet_id]);
            if (empty($walletIds)) {
                return;
            }

            // Hitung berapa dari wallet yang disebut yang benar-benar milik keluarga.
            $validCount = Wallet::whereIn('id', $walletIds)
                ->where('family_id', $familyId)
                ->count();

            if ($validCount !== count(array_unique($walletIds))) {
                $validator->errors()->add(
                    'from_wallet_id',
                    'Dompet asal atau tujuan bukan milik keluargamu.'
                );
            }
        });
    }
}
