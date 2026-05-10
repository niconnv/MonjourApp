<?php

/**
 * ==========================================================================
 * Migration: Tabel transaction_attachments (Lampiran Transaksi)
 * ==========================================================================
 *
 * Menyimpan file lampiran untuk setiap transaksi.
 * Satu transaksi bisa punya banyak lampiran (multi-file).
 *
 * CONTOH LAMPIRAN:
 * - Foto struk belanja
 * - Screenshot transfer bank
 * - PDF kwitansi
 *
 * BATASAN:
 * - Max file size: 5MB per file
 * - Tipe yang diizinkan: JPG, PNG, WEBP, PDF
 * - File disimpan di storage/app/attachments/
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('transaction_id')->constrained('transactions')->cascadeOnDelete();

            // Path file di Laravel Storage (contoh: "attachments/uuid.jpg")
            $table->string('file_path');

            // Nama asli file saat di-upload (contoh: "struk-belanja.jpg")
            $table->string('file_name');

            // MIME type untuk validasi dan preview di client
            // Contoh: "image/jpeg", "image/png", "application/pdf"
            $table->string('file_type');

            // Ukuran file dalam bytes (untuk info di UI)
            // Contoh: 1048576 = 1MB
            $table->bigInteger('file_size')->unsigned();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_attachments');
    }
};
