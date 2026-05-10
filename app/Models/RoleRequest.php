<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ==========================================================================
 * RoleRequest Model — Pengajuan Jadi Kepala Keluarga
 * ==========================================================================
 *
 * Model untuk menyimpan pengajuan perubahan role dari anggota keluarga.
 * Saat ini dipakai untuk pengajuan jadi admin (kepala keluarga).
 *
 * STATUS:
 * - pending   : Menunggu keputusan admin
 * - approved  : Disetujui — pemohon jadi admin, admin lama jadi member
 * - rejected  : Ditolak — tidak ada perubahan role
 *
 * ALUR:
 * 1. Member kirim pengajuan → status 'pending'
 * 2. Admin terima notifikasi → review pengajuan
 * 3. Admin approve/reject → status berubah, role di-swap jika approved
 */
class RoleRequest extends Model
{
    use HasUuids;

    protected $fillable = [
        'requester_id',
        'family_id',
        'requested_role',
        'reason',
        'status',
        'processed_by',
        'admin_note',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
        ];
    }

    // ==================== RELASI ====================

    /**
     * User yang mengajukan permohonan.
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    /**
     * Keluarga yang terkait.
     */
    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * Admin yang memproses pengajuan.
     */
    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    // ==================== HELPER METHODS ====================

    /** Apakah pengajuan masih menunggu keputusan? */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /** Apakah pengajuan sudah disetujui? */
    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    /** Apakah pengajuan ditolak? */
    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
