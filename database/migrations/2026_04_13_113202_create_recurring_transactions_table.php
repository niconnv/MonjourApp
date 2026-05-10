<?php

/**
 * ==========================================================================
 * Migration: Tabel recurring_transactions (Transaksi Berulang)
 * ==========================================================================
 *
 * Menyimpan template transaksi yang dijalankan secara otomatis
 * pada jadwal tertentu oleh Laravel Scheduler.
 *
 * CONTOH:
 * - Gaji bulanan (income, monthly, setiap tanggal 25)
 * - Cicilan rumah (expense, monthly, setiap tanggal 10)
 * - Langganan Netflix (expense, monthly, setiap tanggal 1)
 *
 * ALUR KERJA:
 * 1. Admin buat recurring transaction dengan frekuensi tertentu
 * 2. Laravel Scheduler cek setiap hari: ada recurring yang jatuh tempo?
 * 3. Jika ya, auto-create transaksi baru di tabel transactions
 * 4. Update next_due_date ke jadwal berikutnya
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('wallet_id')->constrained('wallets')->cascadeOnDelete();

            // Template transaksi
            $table->enum('type', ['income', 'expense']);
            $table->decimal('amount', 15, 2);
            $table->string('description');

            // Frekuensi pengulangan
            $table->enum('frequency', ['daily', 'weekly', 'monthly', 'yearly']);

            // Tanggal mulai dan jadwal eksekusi berikutnya
            $table->date('start_date');
            $table->date('next_due_date');

            // Tanggal berakhir (null = selamanya sampai di-pause/dihapus)
            $table->date('end_date')->nullable();

            // Toggle pause/resume
            $table->boolean('is_active')->default(true);

            // Kapan terakhir kali dieksekusi (null = belum pernah)
            $table->timestamp('last_executed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_transactions');
    }
};
