<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ==========================================================================
 * FamilyMember Model — Anggota Keluarga
 * ==========================================================================
 *
 * Tabel pivot yang menghubungkan User dengan Family.
 * Setiap record menunjukkan seorang user adalah anggota sebuah keluarga
 * dengan role (hak akses) tertentu.
 *
 * ROLE:
 * - admin   : Full akses — CRUD wallet, budget, invite/remove member
 * - member  : Catat transaksi, lihat laporan, edit transaksi sendiri
 * - viewer  : Read-only — hanya lihat dashboard & laporan
 */
class FamilyMember extends Model
{
    use HasFactory, HasUuids;

    // Tabel ini tidak pakai timestamps (created_at & updated_at)
    // Karena sudah ada kolom joined_at yang lebih spesifik
    public $timestamps = false;

    protected $fillable = [
        'family_id',
        'user_id',
        'role',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
        ];
    }

    // ==================== RELASI ====================

    /**
     * Keluarga yang diikuti.
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * User yang menjadi anggota.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ==================== HELPER METHODS ====================

    /**
     * Cek apakah anggota ini adalah admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Cek apakah anggota ini adalah member.
     */
    public function isMember(): bool
    {
        return $this->role === 'member';
    }

    /**
     * Cek apakah anggota ini adalah viewer.
     */
    public function isViewer(): bool
    {
        return $this->role === 'viewer';
    }
}
