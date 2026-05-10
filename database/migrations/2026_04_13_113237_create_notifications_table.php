<?php

/**
 * ==========================================================================
 * Migration: Tabel notifications (Notifikasi)
 * ==========================================================================
 *
 * Menyimpan notifikasi untuk anggota keluarga.
 *
 * TIPE NOTIFIKASI:
 * - budget_alert    : "Wallet Makan sudah 80% dari budget!"
 * - bill_reminder   : "Listrik PLN jatuh tempo 3 hari lagi"
 * - monthly_summary : "Rekap bulan Maret: pengeluaran Rp 5.2jt"
 *
 * user_id NULLABLE:
 * - Jika null = notifikasi untuk SEMUA anggota keluarga
 * - Jika diisi = notifikasi khusus untuk user tertentu
 *
 * read_at:
 * - Null = belum dibaca
 * - Ada timestamp = sudah dibaca pada waktu tersebut
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('family_id')->constrained('families')->cascadeOnDelete();

            // Null = notifikasi untuk semua anggota keluarga
            $table->foreignUuid('user_id')->nullable()->constrained('users')->cascadeOnDelete();

            // Tipe notifikasi untuk filtering dan icon di client
            $table->string('type');  // 'budget_alert', 'bill_reminder', 'monthly_summary'

            $table->string('title');    // "Budget Alert: Wallet Makan"
            $table->text('body');       // "Pengeluaran sudah 85% dari budget Rp 2.000.000"

            // Data tambahan dalam JSON (opsional)
            // Contoh: { "wallet_id": "xxx", "percentage": 85 }
            $table->json('data')->nullable();

            // Null = belum dibaca, timestamp = waktu dibaca
            $table->timestamp('read_at')->nullable();

            $table->timestamp('created_at')->useCurrent();

            // Index: notifikasi belum dibaca per user
            $table->index(['user_id', 'read_at']);
            $table->index(['family_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
