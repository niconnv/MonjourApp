<?php

/**
 * ==========================================================================
 * Migration: Tabel wallet_budgets (Budget Override Per Bulan)
 * ==========================================================================
 *
 * Tabel ini menyimpan budget spesifik per wallet per bulan.
 * Kalau tidak ada record di tabel ini, sistem pakai default_budget dari wallet.
 *
 * CONTOH PENGGUNAAN:
 * - Wallet "Makan" default budget Rp 2.000.000/bulan
 * - Bulan Desember (natal/tahun baru) override jadi Rp 3.500.000
 * - Bulan Ramadhan override jadi Rp 2.500.000
 * - Bulan lain tetap pakai default Rp 2.000.000
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_budgets', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('wallet_id')->constrained('wallets')->cascadeOnDelete();

            // Bulan (1-12) dan tahun untuk budget override
            $table->tinyInteger('month')->unsigned();  // 1 = Januari, 12 = Desember
            $table->smallInteger('year')->unsigned();   // 2026, 2027, dll

            // Jumlah budget untuk bulan tersebut
            $table->decimal('amount', 15, 2);

            $table->timestamps();

            // Satu wallet hanya boleh punya satu budget per bulan per tahun
            $table->unique(['wallet_id', 'month', 'year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_budgets');
    }
};
