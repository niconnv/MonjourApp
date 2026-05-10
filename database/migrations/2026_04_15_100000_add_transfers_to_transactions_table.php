<?php

/**
 * ==========================================================================
 * Migration: Tambah fitur Transfer Antar Wallet di tabel transactions
 * ==========================================================================
 *
 * KONSEP TRANSFER:
 * Transfer dari Wallet A ke Wallet B dicatat sebagai DUA transaksi berpasangan:
 * - 1 transaksi type=`transfer_out` di Wallet A (mengurangi saldo A)
 * - 1 transaksi type=`transfer_in`  di Wallet B (menambah saldo B)
 * Keduanya dihubungkan dengan `transfer_group_id` (UUID yang sama).
 *
 * KENAPA DIPISAH JADI 2 BARIS?
 * - Timeline transaksi per wallet jadi konsisten (tiap transaksi punya 1 wallet).
 * - Saldo per wallet tetap bisa dihitung dengan 1 query sederhana.
 * - Cascade soft-delete: hapus salah satu = hapus pasangannya via group_id.
 *
 * KENAPA BUKAN income/expense BIASA?
 * - Summary keluarga tidak boleh double-count: transfer bukan uang baru masuk
 *   ke keluarga, hanya pindah kantong. Tipe terpisah memudahkan exclude di
 *   aggregation (mis. dashboard summary).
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

        // Ubah enum `type`: tambah 'transfer_out' dan 'transfer_in'.
        // MySQL/MariaDB: pakai ALTER TABLE MODIFY COLUMN (1 statement).
        // SQLite (dipakai di testing): doesn't support MODIFY COLUMN apalagi
        // mengubah CHECK constraint dari kolom ENUM yang sudah ada. Solusinya
        // drop kolom lalu re-add sebagai plain string (tabel biasanya kosong
        // saat test migration).
        if ($driver === 'mysql' || $driver === 'mariadb') {
            DB::statement(
                "ALTER TABLE transactions MODIFY COLUMN type
                 ENUM('income','expense','transfer_out','transfer_in') NOT NULL"
            );
        } elseif ($driver === 'sqlite') {
            Schema::table('transactions', function (Blueprint $table) {
                // Drop dulu index yang refer ke kolom `type`, kalau tidak
                // SQLite akan menolak drop column (index jadi orphan).
                $table->dropIndex(['family_id', 'type']);
                $table->dropColumn('type');
            });
            Schema::table('transactions', function (Blueprint $table) {
                // SQLite tidak enforce enum strict; plain string cukup.
                // Validasi tipe dilakukan di aplikasi (Form Request).
                $table->string('type', 20)->after('wallet_id');
                // Re-create index untuk jaga performa query filter-by-type.
                $table->index(['family_id', 'type']);
            });
        }

        Schema::table('transactions', function (Blueprint $table) {
            // UUID grup transfer — sama untuk 2 transaksi berpasangan.
            // Nullable karena transaksi biasa (income/expense) tidak punya pair.
            $table->uuid('transfer_group_id')->nullable()->after('wallet_id');

            // Index supaya lookup pair (cascade delete/restore) cepat.
            $table->index('transfer_group_id');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex(['transfer_group_id']);
            $table->dropColumn('transfer_group_id');
        });

        $driver = DB::getDriverName();

        if ($driver === 'mysql' || $driver === 'mariadb') {
            // Kembalikan enum ke bentuk semula.
            // Catatan: kalau ada row dengan type transfer_*, statement ini akan
            // gagal — di production, migrasikan dulu row-nya sebelum rollback.
            DB::statement(
                "ALTER TABLE transactions MODIFY COLUMN type ENUM('income','expense') NOT NULL"
            );
        } elseif ($driver === 'sqlite') {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropColumn('type');
            });
            Schema::table('transactions', function (Blueprint $table) {
                $table->string('type', 20)->after('wallet_id');
            });
        }
    }
};
