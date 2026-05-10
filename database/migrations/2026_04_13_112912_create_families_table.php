<?php

/**
 * ==========================================================================
 * Migration: Tabel families
 * ==========================================================================
 *
 * Tabel ini menyimpan data keluarga (family group).
 * Setiap keluarga adalah satu unit yang mengelola keuangan bersama.
 *
 * KONSEP:
 * - Saat user register, otomatis dibuatkan 1 family baru
 * - Anggota keluarga lain bisa join via invite_code
 * - invite_code = kode 6 karakter unik untuk undang anggota
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('families', function (Blueprint $table) {
            // UUID sebagai primary key (konsisten dengan tabel users)
            $table->uuid('id')->primary();

            // Nama keluarga, contoh: "Keluarga Budi"
            $table->string('name');

            // Kode undangan 6 karakter unik (contoh: "AB12CD")
            // Digunakan anggota keluarga lain untuk join
            $table->string('invite_code', 6)->unique();

            // Siapa yang membuat keluarga ini (FK ke users)
            $table->foreignUuid('created_by')->constrained('users')->cascadeOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('families');
    }
};
