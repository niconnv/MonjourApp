<?php

/**
 * ==========================================================================
 * Migration: Tabel transactions (Transaksi Keuangan)
 * ==========================================================================
 *
 * Tabel inti aplikasi — menyimpan setiap pencatatan keuangan.
 * Setiap transaksi masuk ke satu wallet dan dicatat oleh satu user.
 *
 * TIPE TRANSAKSI:
 * - income  : Pemasukan (gaji, bonus, transferan)
 * - expense : Pengeluaran (belanja, tagihan, cicilan)
 *
 * KENAPA ADA family_id DAN user_id?
 * - family_id : Untuk query semua transaksi keluarga (dashboard, laporan)
 * - user_id   : Untuk tahu siapa yang mencatat (activity log, permission)
 * Meskipun bisa didapat lewat wallet → family, menyimpan family_id langsung
 * di sini membuat query jauh lebih cepat (tidak perlu JOIN).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Keluarga & pencatat
            $table->foreignUuid('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('wallet_id')->constrained('wallets')->cascadeOnDelete();

            // Tipe: pemasukan atau pengeluaran
            $table->enum('type', ['income', 'expense']);

            // Jumlah uang (mendukung sampai triliunan: 15 digit, 2 desimal)
            $table->decimal('amount', 15, 2);

            // Keterangan singkat (contoh: "Belanja Pasar Minggu")
            $table->string('description');

            // Catatan detail opsional (contoh: "Beli sayur, daging, bumbu dapur")
            $table->text('note')->nullable();

            // Tanggal transaksi — bisa berbeda dari created_at
            // Contoh: user mencatat hari ini tapi transaksi terjadi kemarin
            $table->date('transaction_date');

            $table->timestamps();
            $table->softDeletes();

            // Index untuk query yang sering dipakai
            $table->index(['family_id', 'transaction_date']); // Dashboard & laporan per periode
            $table->index(['wallet_id', 'transaction_date']); // Transaksi per wallet per periode
            $table->index(['family_id', 'type']);              // Filter income/expense
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
