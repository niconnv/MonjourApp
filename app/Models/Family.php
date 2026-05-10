<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * ==========================================================================
 * Family Model — Keluarga
 * ==========================================================================
 *
 * Representasi satu unit keluarga yang mengelola keuangan bersama.
 * Setiap family punya anggota (members), wallet, transaksi, tag, dll.
 *
 * INVITE CODE:
 * Kode 6 karakter unik yang digunakan anggota baru untuk join keluarga.
 * Contoh: "AB12CD". Bisa di-regenerate oleh admin kapan saja.
 */
class Family extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'name',
        'invite_code',
        'created_by',
    ];

    // ==================== RELASI ====================

    /**
     * User yang membuat keluarga ini.
     * Relasi: Family belongsTo User (melalui kolom created_by)
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Semua anggota keluarga (lewat tabel pivot family_members).
     */
    public function members(): HasMany
    {
        return $this->hasMany(FamilyMember::class);
    }

    /**
     * Semua wallet milik keluarga ini.
     */
    public function wallets(): HasMany
    {
        return $this->hasMany(Wallet::class);
    }

    /**
     * Semua transaksi keluarga ini.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * Semua tag milik keluarga ini.
     */
    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }

    /**
     * Semua recurring transaction keluarga ini.
     */
    public function recurringTransactions(): HasMany
    {
        return $this->hasMany(RecurringTransaction::class);
    }

    /**
     * Semua bill reminder keluarga ini.
     */
    public function billReminders(): HasMany
    {
        return $this->hasMany(BillReminder::class);
    }

    /**
     * Semua activity log keluarga ini.
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * Semua notifikasi keluarga ini.
     */
    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
