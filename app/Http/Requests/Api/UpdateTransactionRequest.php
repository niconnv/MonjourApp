<?php

namespace App\Http\Requests\Api;

use App\Models\Tag;
use App\Models\Wallet;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ==========================================================================
 * UpdateTransactionRequest — Validasi Update Transaksi
 * ==========================================================================
 *
 * Semua field opsional (pakai 'sometimes'). User bisa update hanya sebagian field.
 * Tetap ada validasi bahwa wallet & tag milik keluarga.
 */
class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'wallet_id' => ['sometimes', 'required', 'string', 'exists:wallets,id'],
            'type' => ['sometimes', 'required', 'string', Rule::in(['income', 'expense'])],
            'amount' => ['sometimes', 'required', 'numeric', 'min:0.01', 'max:99999999999.99'],
            'description' => ['sometimes', 'required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'transaction_date' => ['sometimes', 'required', 'date', 'before_or_equal:today'],

            // Tag (opsional, array UUID). Jika dikirim, akan replace tag lama.
            'tag_ids' => ['nullable', 'array', 'max:10'],
            'tag_ids.*' => ['string', 'exists:tags,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'wallet_id.exists' => 'Dompet tidak ditemukan.',
            'type.in' => 'Tipe transaksi harus income atau expense.',
            'amount.min' => 'Jumlah harus lebih dari 0.',
            'description.max' => 'Keterangan maksimal 255 karakter.',
            'note.max' => 'Catatan maksimal 2000 karakter.',
            'transaction_date.before_or_equal' => 'Tanggal transaksi tidak boleh di masa depan.',
            'tag_ids.max' => 'Maksimal 10 tag per transaksi.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $familyId = $this->user()->familyMember?->family_id;
            if (!$familyId) {
                return;
            }

            if ($this->filled('wallet_id')) {
                $walletExists = Wallet::where('id', $this->wallet_id)
                    ->where('family_id', $familyId)
                    ->exists();
                if (!$walletExists) {
                    $validator->errors()->add('wallet_id', 'Dompet bukan milik keluargamu.');
                }
            }

            if ($this->filled('tag_ids') && is_array($this->tag_ids)) {
                $validTagCount = Tag::whereIn('id', $this->tag_ids)
                    ->where('family_id', $familyId)
                    ->count();
                if ($validTagCount !== count($this->tag_ids)) {
                    $validator->errors()->add('tag_ids', 'Ada tag yang bukan milik keluargamu.');
                }
            }
        });
    }
}
