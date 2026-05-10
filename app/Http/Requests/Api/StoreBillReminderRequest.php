<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ==========================================================================
 * StoreBillReminderRequest — Validasi Buat Pengingat Tagihan
 * ==========================================================================
 *
 * Form Request untuk validasi saat admin membuat bill reminder baru.
 * Bill reminder berbeda dari recurring transaction:
 * - Recurring = auto-create transaksi (jumlah tetap)
 * - Bill reminder = hanya kirim notifikasi (jumlah bisa berubah)
 *
 * FIELD:
 * - wallet_id          : Wallet terkait (opsional)
 * - name               : Nama tagihan (wajib, contoh: "Listrik PLN")
 * - amount             : Perkiraan nominal (opsional, bisa berubah tiap bulan)
 * - due_day            : Tanggal jatuh tempo setiap bulan (1-31)
 * - remind_days_before : Berapa hari sebelumnya diingatkan (default 3)
 *
 * CONTOH REQUEST BODY:
 * {
 *   "name": "Listrik PLN",
 *   "amount": 350000,
 *   "due_day": 20,
 *   "remind_days_before": 3,
 *   "wallet_id": null
 * }
 */
class StoreBillReminderRequest extends FormRequest
{
  public function authorize(): bool
  {
    return true;
  }

  public function rules(): array
  {
    // Ambil family_id untuk validasi wallet ownership
    $familyId = auth('api')->user()->familyMember?->family_id;

    return [
      'wallet_id' => [
        'nullable',
        'uuid',
        Rule::exists('wallets', 'id')->where('family_id', $familyId),
      ],
      'name' => ['required', 'string', 'max:255'],
      'amount' => ['nullable', 'numeric', 'min:0', 'max:99999999999.99'],
      'due_day' => ['required', 'integer', 'min:1', 'max:31'],
      'remind_days_before' => ['nullable', 'integer', 'min:1', 'max:30'],
    ];
  }

  public function messages(): array
  {
    return [
      'wallet_id.exists' => 'Dompet tidak ditemukan atau bukan milik keluarga Anda.',
      'name.required' => 'Nama tagihan wajib diisi.',
      'name.max' => 'Nama tagihan maksimal 255 karakter.',
      'amount.numeric' => 'Nominal harus berupa angka.',
      'amount.min' => 'Nominal tidak boleh negatif.',
      'due_day.required' => 'Tanggal jatuh tempo wajib diisi.',
      'due_day.integer' => 'Tanggal jatuh tempo harus berupa angka.',
      'due_day.min' => 'Tanggal jatuh tempo minimal 1.',
      'due_day.max' => 'Tanggal jatuh tempo maksimal 31.',
      'remind_days_before.integer' => 'Hari pengingat harus berupa angka.',
      'remind_days_before.min' => 'Hari pengingat minimal 1.',
      'remind_days_before.max' => 'Hari pengingat maksimal 30 hari.',
    ];
  }
}
