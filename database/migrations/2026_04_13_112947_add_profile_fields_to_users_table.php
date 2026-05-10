<?php

/**
 * ==========================================================================
 * Migration: Tambah kolom profil ke tabel users
 * ==========================================================================
 *
 * Menambahkan kolom-kolom baru untuk personalisasi user:
 * - avatar   : foto profil (path ke file di storage)
 * - timezone : zona waktu user (default Asia/Jakarta)
 * - locale   : bahasa pilihan ('id' atau 'en')
 * - theme    : tema tampilan ('light' atau 'dark')
 *
 * Kolom ini mendukung fitur multi-platform dan personalisasi per user.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Path foto profil di storage (contoh: "avatars/uuid.jpg")
            $table->string('avatar')->nullable()->after('name');

            // Zona waktu user — transaksi ditampilkan sesuai timezone masing-masing
            // Default Asia/Jakarta (WIB) karena target utama keluarga Indonesia
            $table->string('timezone')->default('Asia/Jakarta')->after('password');

            // Bahasa pilihan: 'id' (Indonesia) atau 'en' (English)
            $table->string('locale', 2)->default('id')->after('timezone');

            // Tema tampilan: light mode atau dark mode
            $table->enum('theme', ['light', 'dark'])->default('light')->after('locale');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['avatar', 'timezone', 'locale', 'theme']);
        });
    }
};
