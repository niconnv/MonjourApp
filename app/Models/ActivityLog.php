<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ==========================================================================
 * ActivityLog Model — Riwayat Aktivitas Keluarga
 * ==========================================================================
 *
 * Mencatat setiap aktivitas penting anggota keluarga untuk transparansi.
 *
 * CONTOH:
 * - "Budi mencatat pengeluaran Rp 150.000 di wallet Makan"
 * - "Siti mengubah budget wallet Transport dari Rp 500.000 ke Rp 750.000"
 * - "Budi menghapus transaksi Belanja Pasar"
 *
 * PROPERTIES (json):
 * Data tambahan seperti old/new value untuk audit trail.
 * Contoh: { "old": { "amount": 100000 }, "new": { "amount": 150000 } }
 */
class ActivityLog extends Model
{
    use HasUuids;

    // Hanya punya created_at, tidak perlu updated_at (log immutable)
    const UPDATED_AT = null;

    protected $fillable = [
        'family_id',
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'description',
        'properties',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',  // Otomatis encode/decode JSON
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
}
