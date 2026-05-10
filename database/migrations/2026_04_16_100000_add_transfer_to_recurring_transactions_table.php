<?php

/**
 * ==========================================================================
 * Migration: Tambah fitur Transfer di tabel recurring_transactions
 * ==========================================================================
 *
 * KONSEP:
 * Recurring transfer adalah template "auto-budgeting" — misal: "tiap tanggal 1,
 * pindahkan Rp 500.000 dari Dompet Utama ke Dompet Makan".
 *
 * KENAPA PERLU MIGRASI?
 * Tabel `recurring_transactions` saat ini hanya mendukung income/expense
 * (1 wallet). Untuk transfer butuh 2 wallet → tambah kolom `to_wallet_id`
 * dan perluas enum `type` agar menerima nilai 'transfer'.
 *
 * KOMPATIBILITAS DRIVER:
 * - MySQL/MariaDB: ALTER TABLE MODIFY COLUMN ENUM(...) aman.
 * - SQLite (testing): tidak support MODIFY ENUM, solusinya drop kolom lalu
 *   re-add sebagai string. Perlu drop index yang refer ke kolom dulu agar
 *   tidak orphan.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        // 1. Perluas enum `type` → tambah 'transfer'.
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement(
                "ALTER TABLE recurring_transactions MODIFY COLUMN type
                 ENUM('income','expense','transfer') NOT NULL"
            );
        } elseif ($driver === 'sqlite') {
            // SQLite: drop column → re-add as string.
            // Tabel recurring_transactions tidak punya index di kolom `type`
            // (lihat migrasi awal), jadi aman drop langsung.
            Schema::table('recurring_transactions', function (Blueprint $table) {
                $table->dropColumn('type');
            });
            Schema::table('recurring_transactions', function (Blueprint $table) {
                // Plain string — validasi tipe dilakukan di Form Request.
                $table->string('type', 20)->after('wallet_id');
            });
        }

        // 2. Tambah kolom `to_wallet_id` (nullable, hanya diisi kalau transfer).
        Schema::table('recurring_transactions', function (Blueprint $table) {
            $table->foreignUuid('to_wallet_id')
                ->nullable()
                ->after('wallet_id')
                ->constrained('wallets')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Drop foreign key + kolom `to_wallet_id`.
        Schema::table('recurring_transactions', function (Blueprint $table) {
            // dropConstrainedForeignId aman untuk foreignUuid juga (Laravel 11+).
            $table->dropConstrainedForeignId('to_wallet_id');
        });

        $driver = DB::getDriverName();

        // Kembalikan enum `type` ke bentuk semula (income/expense).
        // Catatan: row dengan type='transfer' akan menyebabkan statement ini
        // gagal di MySQL — migrasikan dulu row tersebut sebelum rollback.
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement(
                "ALTER TABLE recurring_transactions MODIFY COLUMN type ENUM('income','expense') NOT NULL"
            );
        } elseif ($driver === 'sqlite') {
            Schema::table('recurring_transactions', function (Blueprint $table) {
                $table->dropColumn('type');
            });
            Schema::table('recurring_transactions', function (Blueprint $table) {
                $table->string('type', 20)->after('wallet_id');
            });
        }
    }
};
