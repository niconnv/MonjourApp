<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ==========================================================================
 * Notification Model — Notifikasi
 * ==========================================================================
 *
 * Notifikasi untuk anggota keluarga. Bisa ditargetkan ke user spesifik
 * atau ke seluruh anggota keluarga (user_id = null).
 *
 * TIPE:
 * - budget_alert    : "Wallet Makan sudah 85% dari budget!"
 * - bill_reminder   : "Listrik PLN jatuh tempo 3 hari lagi"
 * - monthly_summary : "Rekap Maret: pengeluaran Rp 5.2jt, hemat 10%"
 *
 * STATUS BACA:
 * - read_at = null → belum dibaca
 * - read_at = timestamp → sudah dibaca
 */
class Notification extends Model
{
    use HasUuids;

    // Hanya punya created_at
    const UPDATED_AT = null;

    protected $fillable = [
        'family_id',
        'user_id',
        'type',
        'title',
        'body',
        'data',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',       // Auto encode/decode JSON
            'read_at' => 'datetime',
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

    // ==================== HELPER METHODS ====================

    /**
     * Cek apakah notifikasi sudah dibaca.
     */
    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    /**
     * Tandai notifikasi sebagai sudah dibaca.
     */
    public function markAsRead(): void
    {
        $this->update(['read_at' => now()]);
    }
}
