<?php

/**
 * ==========================================================================
 * Migration: Tabel tags (Label Transaksi)
 * ==========================================================================
 *
 * Tag adalah label fleksibel yang bisa ditempel ke transaksi.
 * Berbeda dengan wallet yang fungsinya sebagai "kantong",
 * tag berfungsi untuk kategorisasi tambahan yang lebih detail.
 *
 * CONTOH TAG:
 * - #belanja-online, #sekolah-anak, #darurat, #hiburan
 *
 * Tag dibuat per keluarga — setiap keluarga punya set tag sendiri.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Tag milik keluarga mana
            $table->foreignUuid('family_id')->constrained('families')->cascadeOnDelete();

            // Nama tag (contoh: "belanja-online", "sekolah-anak")
            $table->string('name');

            // Warna tag untuk UI (opsional)
            $table->string('color', 7)->nullable();

            $table->timestamps();

            // Nama tag harus unik dalam satu keluarga
            $table->unique(['family_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tags');
    }
};
