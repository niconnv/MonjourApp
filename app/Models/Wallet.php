<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * ==========================================================================
 * Wallet Model — Kantong/Dompet Keuangan
 * ==========================================================================
 *
 * Wallet adalah kantong virtual tempat uang keluarga dikelola.
 * Setiap wallet punya budget bulanan dan bisa diisi transaksi.
 *
 * TIPE:
 * - regular : Pengeluaran rutin (Makan, Transport, Listrik)
 * - savings : Tabungan dengan target (Liburan, Dana Darurat)
 *
 * SOFT DELETE:
 * Wallet yang dihapus masuk "trash" selama 30 hari.
 * Bisa di-restore atau dihapus permanen oleh admin.
 */
class Wallet extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'family_id',
        'name',
        'color',
        'icon',
        'type',
        'default_budget',
        'initial_balance',
        'savings_target',
        'alert_threshold',
        'description',
        'is_pinned',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'default_budget' => 'decimal:2',
            'initial_balance' => 'decimal:2',
            'savings_target' => 'decimal:2',
            'alert_threshold' => 'integer',
            'is_pinned' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    // ==================== RELASI ====================

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function budgets(): HasMany
    {
        return $this->hasMany(WalletBudget::class);
    }

    public function recurringTransactions(): HasMany
    {
        return $this->hasMany(RecurringTransaction::class);
    }

    public function billReminders(): HasMany
    {
        return $this->hasMany(BillReminder::class);
    }

    // ==================== HELPER METHODS ====================

    /**
     * Cek apakah wallet ini bertipe tabungan.
     */
    public function isSavings(): bool
    {
        return $this->type === 'savings';
    }

    /**
     * Hitung saldo kumulatif wallet (mirip rekening bank).
     *
     * Rumus: initial_balance + SUM(income) + SUM(transfer_in)
     *                        - SUM(expense) - SUM(transfer_out)
     * across ALL TIME (bukan cuma bulan ini).
     *
     * Dipakai untuk validasi agar saldo tidak boleh minus saat create
     * expense / transfer_out, juga untuk display saldo riil di UI.
     *
     * NOTE: Transaksi yang sudah soft-deleted TIDAK dihitung karena
     * default scope Eloquent akan mengecualikannya.
     */
    public function calculateBalance(): float
    {
        $totals = $this->transactions()
            ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expense,
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income,
                COALESCE(SUM(CASE WHEN type = 'transfer_in' THEN amount ELSE 0 END), 0) as transfer_in,
                COALESCE(SUM(CASE WHEN type = 'transfer_out' THEN amount ELSE 0 END), 0) as transfer_out
            ")
            ->first();

        return (float) ($this->initial_balance ?? 0)
            + (float) $totals->income
            + (float) $totals->transfer_in
            - (float) $totals->expense
            - (float) $totals->transfer_out;
    }
}
