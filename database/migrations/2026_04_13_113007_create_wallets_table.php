<?php

/**
 * ==========================================================================
 * Migration: Tabel wallets (Kantong/Dompet)
 * ==========================================================================
 *
 * Wallet adalah "kantong" keuangan keluarga. Setiap wallet punya budget
 * bulanan dan warna untuk identifikasi visual di UI.
 *
 * TIPE WALLET:
 * - regular : Kantong pengeluaran biasa (Makan, Transport, Listrik)
 * - savings : Kantong tabungan dengan target (Liburan, Dana Darurat)
 *
 * FITUR:
 * - Budget alert: notifikasi saat pengeluaran melebihi threshold
 * - Pin: wallet favorit ditampilkan prioritas di dashboard
 * - Soft delete: wallet yang dihapus masuk trash 30 hari
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Wallet milik keluarga mana (bukan per user, tapi per family)
            $table->foreignUuid('family_id')->constrained('families')->cascadeOnDelete();

            // Identitas wallet
            $table->string('name');                         // "Makan", "Transport"
            $table->string('color', 7)->default('#3B82F6'); // Hex color untuk UI
            $table->string('icon')->nullable();             // Nama icon (heroicon)

            // Tipe: regular (pengeluaran) atau savings (tabungan)
            $table->enum('type', ['regular', 'savings'])->default('regular');

            // Budget default per bulan (bisa di-override lewat wallet_budgets)
            $table->decimal('default_budget', 15, 2)->default(0);

            // Target tabungan — hanya dipakai untuk type = savings
            // Contoh: "Liburan Keluarga Rp 10.000.000"
            $table->decimal('savings_target', 15, 2)->nullable();

            // Persentase threshold untuk budget alert (0-100)
            // Contoh: 80 = notifikasi saat pengeluaran mencapai 80% budget
            $table->tinyInteger('alert_threshold')->unsigned()->default(80);

            $table->text('description')->nullable();

            // Pin wallet ke atas dashboard (akses cepat)
            $table->boolean('is_pinned')->default(false);

            // Toggle aktif/nonaktif (tanpa hapus)
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            // Soft delete — wallet yang dihapus masuk trash, bisa di-restore
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
