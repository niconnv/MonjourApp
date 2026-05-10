<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ==========================================================================
 * StoreRecurringTransactionRequest — Validasi Buat Transaksi Berulang
 * ==========================================================================
 *
 * Form Request untuk validasi saat admin membuat recurring transaction baru.
 * Recurring transaction adalah template transaksi yang akan otomatis
 * dijalankan oleh scheduler pada jadwal tertentu.
 *
 * FIELD:
 * - wallet_id    : Wallet sumber (wajib, harus milik keluarga)
 * - to_wallet_id : Wallet tujuan — HANYA untuk type='transfer', wajib & harus
 *                  beda dari wallet_id, milik keluarga yang sama
 * - type         : income | expense | transfer
 * - amount       : Jumlah uang (wajib, minimal 0.01)
 * - description  : Keterangan singkat (wajib)
 * - frequency    : daily | weekly | monthly | yearly
 * - start_date   : Tanggal mulai (wajib, minimal hari ini)
 * - end_date     : Tanggal berakhir (opsional, harus setelah start_date)
 *
 * CONTOH REQUEST (recurring expense):
 * { "wallet_id": "uuid", "type": "expense", "amount": 500000,
 *   "description": "Cicilan rumah", "frequency": "monthly",
 *   "start_date": "2026-05-01" }
 *
 * CONTOH REQUEST (recurring transfer / auto-budgeting):
 * { "wallet_id": "uuid-utama", "to_wallet_id": "uuid-makan",
 *   "type": "transfer", "amount": 500000,
 *   "description": "Alokasi makan bulanan", "frequency": "monthly",
 *   "start_date": "2026-05-01" }
 */
class StoreRecurringTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Ambil family_id user untuk validasi kepemilikan wallet.
        $familyId = auth('api')->user()->familyMember?->family_id;

        return [
            'wallet_id' => [
                'required',
                'uuid',
                Rule::exists('wallets', 'id')->where('family_id', $familyId),
            ],
            // to_wallet_id wajib HANYA jika type='transfer'. Selain itu opsional
            // (boleh tidak dikirim sama sekali). Harus milik family yang sama
            // DAN berbeda dari wallet_id supaya tidak transfer ke diri sendiri.
            'to_wallet_id' => [
                'required_if:type,transfer',
                'nullable',
                'uuid',
                'different:wallet_id',
                Rule::exists('wallets', 'id')->where('family_id', $familyId),
            ],
            'type' => ['required', 'string', Rule::in(['income', 'expense', 'transfer'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:99999999999.99'],
            'description' => ['required', 'string', 'max:255'],
            'frequency' => ['required', 'string', Rule::in(['daily', 'weekly', 'monthly', 'yearly'])],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['nullable', 'date', 'after:start_date'],
        ];
    }

    public function messages(): array
    {
        return [
            'wallet_id.required' => 'Dompet wajib dipilih.',
            'wallet_id.exists' => 'Dompet tidak ditemukan atau bukan milik keluarga Anda.',
            'to_wallet_id.required_if' => 'Dompet tujuan wajib dipilih untuk tipe transfer.',
            'to_wallet_id.different' => 'Dompet tujuan harus berbeda dari dompet asal.',
            'to_wallet_id.exists' => 'Dompet tujuan tidak ditemukan atau bukan milik keluarga Anda.',
            'type.required' => 'Tipe transaksi wajib dipilih.',
            'type.in' => 'Tipe transaksi harus income, expense, atau transfer.',
            'amount.required' => 'Jumlah wajib diisi.',
            'amount.numeric' => 'Jumlah harus berupa angka.',
            'amount.min' => 'Jumlah minimal Rp 0,01.',
            'description.required' => 'Deskripsi wajib diisi.',
            'frequency.required' => 'Frekuensi wajib dipilih.',
            'frequency.in' => 'Frekuensi harus daily, weekly, monthly, atau yearly.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'start_date.after_or_equal' => 'Tanggal mulai minimal hari ini.',
            'end_date.date' => 'Format tanggal berakhir tidak valid.',
            'end_date.after' => 'Tanggal berakhir harus setelah tanggal mulai.',
        ];
    }

    /**
     * Bersihkan to_wallet_id bila type bukan transfer, supaya tidak
     * tersimpan "nyambung" ke wallet padahal bukan transfer.
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('type') !== 'transfer' && $this->has('to_wallet_id')) {
            $this->merge(['to_wallet_id' => null]);
        }
    }
}
