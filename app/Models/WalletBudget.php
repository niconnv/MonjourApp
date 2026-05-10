<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ==========================================================================
 * WalletBudget Model — Budget Override Per Bulan
 * ==========================================================================
 *
 * Record di tabel ini meng-override default_budget wallet untuk bulan tertentu.
 * Kalau tidak ada record, sistem pakai default_budget dari wallet.
 *
 * CONTOH:
 * Wallet "Makan" default Rp 2jt/bulan, tapi Desember di-override jadi Rp 3.5jt.
 */
class WalletBudget extends Model
{
    use HasUuids;

    protected $fillable = [
        'wallet_id',
        'month',
        'year',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    // ==================== RELASI ====================

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }
}
