<?php

/**
 * ==========================================================================
 * Migration: Tabel role_requests — Pengajuan Jadi Kepala Keluarga
 * ==========================================================================
 *
 * Tabel ini menyimpan pengajuan dari anggota keluarga yang ingin
 * menjadi kepala keluarga (admin). Alur:
 *
 * 1. Member/viewer mengirim pengajuan → status 'pending'
 * 2. Admin (kepala keluarga) melihat pengajuan masuk
 * 3. Admin bisa approve atau reject:
 *    - Approve → pemohon jadi admin, admin lama jadi member
 *    - Reject  → pengajuan ditolak, tidak ada perubahan role
 *
 * ATURAN:
 * - Satu user hanya bisa punya 1 pengajuan pending per keluarga
 * - Admin tidak bisa mengajukan (sudah jadi admin)
 * - Jika di-approve, admin lama otomatis turun jadi member
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Siapa yang mengajukan
            $table->foreignUuid('requester_id')->constrained('users')->cascadeOnDelete();

            // Keluarga mana
            $table->foreignUuid('family_id')->constrained('families')->cascadeOnDelete();

            // Role yang diminta (untuk sekarang hanya 'admin', tapi disiapkan fleksibel)
            $table->string('requested_role', 20)->default('admin');

            // Alasan pengajuan (opsional, agar admin punya konteks)
            $table->text('reason')->nullable();

            // Status pengajuan: pending → approved / rejected
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');

            // Siapa yang memproses (admin yang approve/reject)
            $table->foreignUuid('processed_by')->nullable()->constrained('users')->nullOnDelete();

            // Catatan dari admin saat approve/reject (opsional)
            $table->text('admin_note')->nullable();

            // Kapan diproses
            $table->timestamp('processed_at')->nullable();

            $table->timestamps();

            // Satu user hanya bisa punya 1 pengajuan pending per keluarga
            // (tidak pakai unique constraint karena bisa ada riwayat rejected/approved)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_requests');
    }
};
