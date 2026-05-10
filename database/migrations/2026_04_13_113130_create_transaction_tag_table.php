<?php

/**
 * ==========================================================================
 * Migration: Tabel transaction_tag (Pivot Many-to-Many)
 * ==========================================================================
 *
 * Tabel pivot yang menghubungkan transactions dengan tags.
 * Relasi many-to-many: satu transaksi bisa punya banyak tag,
 * dan satu tag bisa dipakai di banyak transaksi.
 *
 * CONTOH:
 * Transaksi "Beli buku anak" bisa punya tag: #sekolah-anak, #belanja-online
 *
 * KONVENSI NAMA:
 * Laravel mengharapkan nama pivot table = kedua model diurutkan alfabet
 * dan dipisah underscore: "tag" + "transaction" → "transaction_tag" (bukan "tag_transaction")
 * Karena t(ag) > t(ransaction) secara alfabet, jadi "transaction_tag"
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaction_tag', function (Blueprint $table) {
            // Pivot table tidak perlu id sendiri, cukup composite primary key
            $table->foreignUuid('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignUuid('tag_id')->constrained('tags')->cascadeOnDelete();

            // Composite primary key — kombinasi harus unik
            $table->primary(['transaction_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_tag');
    }
};
