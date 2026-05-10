<?php

/**
 * ==========================================================================
 * Migration: Tambah recurring_transaction_id ke transactions
 * ==========================================================================
 *
 * Menambahkan foreign key ke tabel transactions untuk melacak
 * transaksi mana yang dibuat secara otomatis oleh recurring transaction.
 *
 * KENAPA NULLABLE?
 * - Transaksi yang dicatat manual oleh user → recurring_transaction_id = null
 * - Transaksi yang dibuat dari recurring → recurring_transaction_id = UUID
 *
 * KENAPA NULL ON DELETE?
 * - Jika recurring template dihapus, transaksi yang sudah dibuat tetap ada
 * - Hanya link-nya yang putus (jadi null)
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  public function up(): void
  {
    Schema::table('transactions', function (Blueprint $table) {
      // FK ke recurring_transactions (nullable — hanya untuk transaksi otomatis)
      $table->foreignUuid('recurring_transaction_id')
        ->nullable()
        ->after('wallet_id')
        ->constrained('recurring_transactions')
        ->nullOnDelete();

      // Index untuk filter: recurring vs manual
      $table->index(['family_id', 'recurring_transaction_id'], 'txn_family_recurring_idx');
    });
  }

  public function down(): void
  {
    Schema::table('transactions', function (Blueprint $table) {
      $table->dropForeign(['recurring_transaction_id']);
      $table->dropIndex('txn_family_recurring_idx');
      $table->dropColumn('recurring_transaction_id');
    });
  }
};
