<?php

/**
 * ==========================================================================
 * Migration: Tabel user_dashboard_widgets (Kustomisasi Dashboard)
 * ==========================================================================
 *
 * Setiap user bisa mengatur tampilan dashboard-nya sendiri:
 * - Widget mana yang ditampilkan
 * - Urutan tampil widget
 *
 * WIDGET YANG TERSEDIA:
 * - summary_cards        : Card saldo, pemasukan, pengeluaran, selisih
 * - pie_chart            : Pie chart pengeluaran per wallet
 * - bar_chart            : Bar chart tren income vs expense 6 bulan
 * - wallet_overview      : Semua wallet + progress bar budget
 * - recent_transactions  : 10 transaksi terakhir
 * - savings_progress     : Progress target tabungan
 * - budget_alerts        : Wallet yang mendekati/melebihi budget
 *
 * Default widget dan urutan akan di-seed saat user pertama kali login.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_dashboard_widgets', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();

            // Nama widget (harus salah satu dari daftar yang tersedia)
            $table->string('widget_type');

            // Urutan tampil (1 = paling atas, 2 = di bawahnya, dst)
            $table->tinyInteger('position')->unsigned();

            // Toggle tampilkan/sembunyikan widget
            $table->boolean('is_visible')->default(true);

            $table->timestamps();

            // Satu user hanya boleh punya satu instance per widget type
            $table->unique(['user_id', 'widget_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_dashboard_widgets');
    }
};
