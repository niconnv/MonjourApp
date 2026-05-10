<?php

/**
 * ==========================================================================
 * Migration: Tabel family_members
 * ==========================================================================
 *
 * Tabel pivot yang menghubungkan user dengan family.
 * Satu user bisa menjadi anggota satu keluarga dengan role tertentu.
 *
 * ROLE:
 * - admin   : Full akses (CRUD wallet, budget, invite/remove member)
 * - member  : Catat transaksi, lihat laporan, edit transaksi sendiri
 * - viewer  : Hanya lihat dashboard & laporan (read-only)
 *
 * Saat user membuat family baru, otomatis ditambahkan sebagai admin.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('family_members', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('family_id')->constrained('families')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();

            // Role menentukan hak akses anggota dalam keluarga
            $table->enum('role', ['admin', 'member', 'viewer'])->default('member');

            // Kapan user bergabung ke keluarga ini
            $table->timestamp('joined_at')->useCurrent();

            // Satu user hanya bisa punya satu posisi per keluarga
            $table->unique(['family_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family_members');
    }
};
