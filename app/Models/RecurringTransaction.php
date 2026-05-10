<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ==========================================================================
 * RecurringTransaction Model — Transaksi Berulang
 * ==========================================================================
 *
 * Template transaksi yang dieksekusi otomatis secara berkala.
 * Laravel Scheduler akan mengecek setiap hari dan membuat transaksi
 * baru di tabel transactions jika sudah jatuh tempo.
 *
 * CONTOH:
 * - Gaji bulanan (income, monthly, tanggal 25)
 * - Cicilan rumah (expense, monthly, tanggal 10)
 * - Uang jajan harian (expense, daily)
 *
 * ALUR:
 * 1. Scheduler cek: apakah next_due_date <= hari ini?
 * 2. Jika ya, buat Transaction baru dari template ini
 * 3. Update next_due_date ke jadwal berikutnya
 * 4. Update last_executed_at
 */
class RecurringTransaction extends Model
{
    use HasUuids;

    protected $fillable = [
        'family_id',
        'user_id',
        'wallet_id',
        'to_wallet_id',
        'type',
        'amount',
        'description',
        'frequency',
        'start_date',
        'next_due_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'start_date' => 'date',
            'next_due_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
            'last_executed_at' => 'datetime',
        ];
    }

    // ==================== RELASI ====================

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * Wallet tujuan (hanya diisi bila type='transfer').
     * Untuk income/expense nilainya null.
     */
    public function toWallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'to_wallet_id');
    }

    /**
     * Semua transaksi yang di-generate dari template ini.
     * Berguna untuk melihat riwayat eksekusi dan membandingkan
     * pemasukan recurring (misal: gaji) vs pemasukan manual.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
