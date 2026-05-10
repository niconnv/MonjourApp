<?php

namespace App\Http\Requests\Api;

use App\Models\Tag;
use App\Models\Wallet;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ==========================================================================
 * BulkTransactionRequest — Validasi Bulk Create Transaksi
 * ==========================================================================
 *
 * Untuk memasukkan banyak transaksi sekaligus dalam satu request.
 * Berguna saat import dari spreadsheet atau catat banyak transaksi
 * sekaligus di akhir bulan.
 *
 * PAYLOAD:
 * ```json
 * {
 *   "transactions": [
 *     { "wallet_id": "...", "type": "expense", "amount": 50000, "description": "...", ... },
 *     { "wallet_id": "...", "type": "expense", "amount": 25000, "description": "...", ... }
 *   ]
 * }
 * ```
 *
 * BATASAN:
 * - Maksimal 100 transaksi per request (biar tidak membebani server)
 */
class BulkTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Wrapper array — wajib minimal 1, maksimal 100 item
            'transactions' => ['required', 'array', 'min:1', 'max:100'],

            // Validasi per item di dalam array
            'transactions.*.wallet_id' => ['required', 'string', 'exists:wallets,id'],
            'transactions.*.type' => ['required', 'string', Rule::in(['income', 'expense'])],
            'transactions.*.amount' => ['required', 'numeric', 'min:0.01', 'max:99999999999.99'],
            'transactions.*.description' => ['required', 'string', 'max:255'],
            'transactions.*.note' => ['nullable', 'string', 'max:2000'],
            'transactions.*.transaction_date' => ['nullable', 'date', 'before_or_equal:today'],
            'transactions.*.tag_ids' => ['nullable', 'array', 'max:10'],
            'transactions.*.tag_ids.*' => ['string', 'exists:tags,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'transactions.required' => 'Data transaksi wajib diisi.',
            'transactions.min' => 'Minimal 1 transaksi.',
            'transactions.max' => 'Maksimal 100 transaksi per request.',
            'transactions.*.wallet_id.required' => 'Dompet wajib dipilih di setiap transaksi.',
            'transactions.*.type.in' => 'Tipe harus income atau expense.',
            'transactions.*.amount.min' => 'Jumlah harus lebih dari 0.',
            'transactions.*.description.required' => 'Keterangan wajib diisi.',
        ];
    }

    /**
     * Cek semua wallet_id & tag_ids milik keluarga user
     * untuk seluruh item di array transactions.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $familyId = $this->user()->familyMember?->family_id;
            if (!$familyId) {
                return;
            }

            $transactions = $this->input('transactions', []);
            if (!is_array($transactions)) {
                return;
            }

            // Kumpulkan semua wallet_id & tag_ids unik
            $walletIds = array_unique(array_filter(array_column($transactions, 'wallet_id')));
            $tagIds = [];
            foreach ($transactions as $tx) {
                if (!empty($tx['tag_ids']) && is_array($tx['tag_ids'])) {
                    $tagIds = array_merge($tagIds, $tx['tag_ids']);
                }
            }
            $tagIds = array_unique($tagIds);

            // Validasi semua wallet milik keluarga
            if (!empty($walletIds)) {
                $validWalletCount = Wallet::whereIn('id', $walletIds)
                    ->where('family_id', $familyId)
                    ->count();
                if ($validWalletCount !== count($walletIds)) {
                    $validator->errors()->add('transactions', 'Ada dompet yang bukan milik keluargamu.');
                }
            }

            // Validasi semua tag milik keluarga
            if (!empty($tagIds)) {
                $validTagCount = Tag::whereIn('id', $tagIds)
                    ->where('family_id', $familyId)
                    ->count();
                if ($validTagCount !== count($tagIds)) {
                    $validator->errors()->add('transactions', 'Ada tag yang bukan milik keluargamu.');
                }
            }
        });
    }
}
