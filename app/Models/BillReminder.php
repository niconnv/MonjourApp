<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ==========================================================================
 * BillReminder Model — Pengingat Tagihan
 * ==========================================================================
 *
 * Pengingat tagihan rutin bulanan. Berbeda dengan RecurringTransaction
 * yang auto-create transaksi, BillReminder hanya mengirim NOTIFIKASI.
 *
 * KENAPA TERPISAH?
 * - Recurring: jumlahnya tetap (gaji, cicilan) → auto-create transaksi
 * - Bill reminder: jumlahnya bisa berubah (listrik, air) → hanya ingatkan
 *
 * CONTOH:
 * - Listrik PLN, jatuh tempo tanggal 20, ingatkan 3 hari sebelumnya
 * - Wifi Indihome, jatuh tempo tanggal 5, ingatkan 2 hari sebelumnya
 */
class BillReminder extends Model
{
    use HasUuids;

    protected $fillable = [
        'family_id',
        'wallet_id',
        'name',
        'amount',
        'due_day',
        'remind_days_before',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_day' => 'integer',
            'remind_days_before' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    // ==================== RELASI ====================

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }
}
