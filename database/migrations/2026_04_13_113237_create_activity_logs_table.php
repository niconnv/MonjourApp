<?php

/**
 * ==========================================================================
 * Migration: Tabel activity_logs (Riwayat Aktivitas)
 * ==========================================================================
 *
 * Mencatat setiap aktivitas penting yang dilakukan anggota keluarga.
 * Tujuannya untuk transparansi keuangan keluarga.
 *
 * CONTOH LOG:
 * - "Budi mencatat pengeluaran Rp 150.000 di wallet Makan"
 * - "Siti menghapus transaksi Belanja Pasar"
 * - "Budi menambahkan wallet baru: Liburan"
 *
 * PROPERTIES (json):
 * Menyimpan data tambahan seperti old/new value saat update.
 * Contoh: { "old": { "amount": 100000 }, "new": { "amount": 150000 } }
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();

            // Jenis aksi yang dilakukan
            $table->string('action');  // 'created', 'updated', 'deleted', 'restored'

            // Model target: nama class yang terkena aksi
            // Contoh: 'transaction', 'wallet', 'family_member'
            $table->string('subject_type');

            // ID model target
            $table->uuid('subject_id');

            // Deskripsi human-readable
            // Contoh: "Mencatat pengeluaran Rp 150.000 di wallet Makan"
            $table->string('description');

            // Data tambahan dalam format JSON (opsional)
            // Contoh: { "old": { "amount": 100000 }, "new": { "amount": 150000 } }
            $table->json('properties')->nullable();

            // Hanya created_at, tidak perlu updated_at (log tidak pernah di-update)
            $table->timestamp('created_at')->useCurrent();

            // Index untuk query riwayat per keluarga per periode
            $table->index(['family_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
