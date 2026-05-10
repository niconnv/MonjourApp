<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

/**
 * ==========================================================================
 * ActivityLogger — Helper Pencatatan Aktivitas
 * ==========================================================================
 *
 * Service class untuk menulis ke tabel activity_logs dengan cara yang konsisten.
 * Dipakai oleh controller saat user melakukan aksi penting (create/update/delete).
 *
 * KENAPA SERVICE SEPARATE?
 * - Di controller, kode jadi ringkas: ActivityLogger::log(...)
 * - Kalau ada perubahan format log, cukup ubah di satu tempat
 * - Bisa di-mock saat unit testing
 *
 * CONTOH PEMAKAIAN:
 * ```php
 * ActivityLogger::log(
 *     action: 'created',
 *     subject: $transaction,
 *     description: "Budi mencatat pengeluaran Rp 150.000 di wallet Makan",
 *     properties: ['amount' => 150000]
 * );
 * ```
 */
class ActivityLogger
{
    /**
     * Catat aktivitas ke activity_logs.
     *
     * @param string $action       Jenis aksi: created, updated, deleted, restored
     * @param Model  $subject      Model target aksi (Transaction, Wallet, dll)
     * @param string $description  Deskripsi human-readable untuk UI
     * @param array  $properties   Data tambahan (old/new values untuk audit)
     */
    public static function log(
        string $action,
        Model $subject,
        string $description,
        array $properties = []
    ): ?ActivityLog {
        $user = auth('api')->user();

        // Kalau tidak ada user yang login (misalnya dipanggil dari command),
        // skip logging — activity_logs butuh user_id.
        if (!$user) {
            return null;
        }

        // Ambil family_id dari subject kalau ada, atau dari user
        $familyId = $subject->family_id ?? $user->familyMember?->family_id;

        if (!$familyId) {
            return null;
        }

        return ActivityLog::create([
            'family_id' => $familyId,
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => get_class($subject),
            'subject_id' => $subject->getKey(),
            'description' => $description,
            'properties' => $properties,
        ]);
    }

    /**
     * Shortcut untuk log aksi "created".
     */
    public static function created(Model $subject, string $description, array $properties = []): ?ActivityLog
    {
        return self::log('created', $subject, $description, $properties);
    }

    /**
     * Shortcut untuk log aksi "updated".
     * Otomatis menyimpan perbandingan field yang berubah di properties.
     */
    public static function updated(Model $subject, string $description, array $changes = []): ?ActivityLog
    {
        return self::log('updated', $subject, $description, ['changes' => $changes]);
    }

    /**
     * Shortcut untuk log aksi "deleted" (soft delete).
     */
    public static function deleted(Model $subject, string $description, array $properties = []): ?ActivityLog
    {
        return self::log('deleted', $subject, $description, $properties);
    }

    /**
     * Shortcut untuk log aksi "restored".
     */
    public static function restored(Model $subject, string $description, array $properties = []): ?ActivityLog
    {
        return self::log('restored', $subject, $description, $properties);
    }
}
