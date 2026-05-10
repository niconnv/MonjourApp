<?php

/**
 * ==========================================================================
 * Migration: Tabel bill_reminders (Pengingat Tagihan)
 * ==========================================================================
 *
 * Menyimpan daftar tagihan rutin yang perlu diingatkan.
 * Berbeda dengan recurring_transactions yang auto-create transaksi,
 * bill_reminders hanya memberi NOTIFIKASI pengingat.
 *
 * KENAPA TERPISAH DARI RECURRING?
 * - Recurring = otomatis buat transaksi (gaji masuk pasti jumlahnya sama)
 * - Bill reminder = hanya ingatkan (tagihan listrik jumlahnya beda tiap bulan)
 *
 * CONTOH:
 * - "Listrik PLN" - jatuh tempo tanggal 20, ingatkan 3 hari sebelumnya
 * - "Wifi Indihome" - jatuh tempo tanggal 5, ingatkan 2 hari sebelumnya
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bill_reminders', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('family_id')->constrained('families')->cascadeOnDelete();

            // Wallet terkait (opsional — tagihan ini biasanya dibayar dari wallet mana)
            $table->foreignUuid('wallet_id')->nullable()->constrained('wallets')->nullOnDelete();

            // Nama tagihan
            $table->string('name');  // "Listrik PLN", "Wifi Indihome"

            // Perkiraan nominal (nullable karena bisa berubah tiap bulan)
            $table->decimal('amount', 15, 2)->nullable();

            // Tanggal jatuh tempo setiap bulan (1-31)
            // Contoh: 20 = setiap tanggal 20
            $table->tinyInteger('due_day')->unsigned();

            // Berapa hari sebelum jatuh tempo diingatkan
            // Contoh: 3 = notifikasi muncul 3 hari sebelum tanggal 20 = tanggal 17
            $table->tinyInteger('remind_days_before')->unsigned()->default(3);

            // Toggle aktif/nonaktif
            $table->boolean('is_active')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_reminders');
    }
};
