<?php

namespace App\Http\Requests\Api;

use App\Models\Tag;
use App\Models\Wallet;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ==========================================================================
 * StoreTransactionRequest — Validasi Buat Transaksi Baru
 * ==========================================================================
 *
 * Form Request untuk validasi saat user mencatat transaksi.
 *
 * FIELD:
 * - wallet_id        : UUID wallet (wajib, harus milik keluarga user)
 * - type             : income | expense (wajib)
 * - amount           : Jumlah uang > 0 (wajib)
 * - description      : Keterangan singkat (wajib)
 * - note             : Catatan detail (opsional)
 * - transaction_date : Tanggal transaksi, default hari ini (opsional)
 * - tag_ids          : Array UUID tag (opsional, maksimal 10 tag)
 *
 * CUSTOM VALIDATION (after):
 * - wallet_id harus milik keluarga user
 * - Semua tag_ids harus milik keluarga user
 */
class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'wallet_id' => ['required', 'string', 'exists:wallets,id'],
            'type' => ['required', 'string', Rule::in(['income', 'expense'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999999.99'],
            'description' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:2000'],
            'transaction_date' => ['nullable', 'date', 'before_or_equal:today'],

            // Tag (opsional, array UUID)
            'tag_ids' => ['nullable', 'array', 'max:10'],
            'tag_ids.*' => ['string', 'exists:tags,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'wallet_id.required' => 'Dompet wajib dipilih.',
            'wallet_id.exists' => 'Dompet tidak ditemukan.',
            'type.required' => 'Tipe transaksi wajib dipilih.',
            'type.in' => 'Tipe transaksi harus income atau expense.',
            'amount.required' => 'Jumlah wajib diisi.',
            'amount.numeric' => 'Jumlah harus berupa angka.',
            'amount.min' => 'Jumlah harus lebih dari 0.',
            'description.required' => 'Keterangan wajib diisi.',
            'description.max' => 'Keterangan maksimal 255 karakter.',
            'note.max' => 'Catatan maksimal 2000 karakter.',
            'transaction_date.before_or_equal' => 'Tanggal transaksi tidak boleh di masa depan.',
            'tag_ids.max' => 'Maksimal 10 tag per transaksi.',
            'tag_ids.*.exists' => 'Ada tag yang tidak valid.',
        ];
    }

    /**
     * Setelah validasi utama, cek bahwa wallet & tag milik keluarga user.
     * Tujuannya: mencegah user dari keluarga A "menyerobot" wallet/tag keluarga B.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $familyId = $this->user()->familyMember?->family_id;
            if (!$familyId) {
                return;
            }

            // Cek wallet milik keluarga
            if ($this->filled('wallet_id')) {
                $walletExists = Wallet::where('id', $this->wallet_id)
                    ->where('family_id', $familyId)
                    ->exists();
                if (!$walletExists) {
                    $validator->errors()->add('wallet_id', 'Dompet bukan milik keluargamu.');
                }
            }

            // Cek semua tag milik keluarga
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
