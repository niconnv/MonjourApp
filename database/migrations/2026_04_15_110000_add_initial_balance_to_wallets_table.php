<?php

/**
 * ==========================================================================
 * Migration: Tambah kolom initial_balance ke tabel wallets
 * ==========================================================================
 *
 * TUJUAN:
 * Setiap wallet sekarang punya saldo masing-masing (mirip rekening bank).
 * Saldo = initial_balance + semua income + transfer_in - expense - transfer_out
 *
 * KENAPA initial_balance diperlukan?
 * User mungkin sudah punya uang di "dompet utama" SEBELUM mulai pakai aplikasi.
 * initial_balance memungkinkan user menginput saldo awal itu, supaya saldo
 * yang tampil di aplikasi sesuai dengan saldo riil di dunia nyata.
 *
 * CONTOH:
 * Wallet "Dompet Utama" dibuat dengan initial_balance = Rp 15.000.000.
 * Lalu transaksi:
 * - Gaji Rp 8jt (income)       → saldo 23jt
 * - Transfer ke Makan 500rb    → saldo 22.5jt
 * - Beli pulsa 100rb (expense) → saldo 22.4jt
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            // Saldo awal wallet (bisa negatif kalau user mau input hutang,
            // tapi umumnya 0 atau positif). Default 0 untuk wallet baru.
            $table->decimal('initial_balance', 15, 2)
                ->default(0)
                ->after('default_budget')
                ->comment('Saldo awal wallet — untuk menghitung saldo kumulatif');
        });
    }

    public function down(): void
    {
        Schema::table('wallets', function (Blueprint $table) {
            $table->dropColumn('initial_balance');
        });
    }
};
