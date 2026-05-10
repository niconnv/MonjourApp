<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * ==========================================================================
 * DatabaseSeeder — Entry Point Semua Seeder
 * ==========================================================================
 *
 * File ini adalah "pintu masuk" saat menjalankan: php artisan db:seed
 * Dari sini kita panggil seeder-seeder lain.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        // Jalankan seeder MonjourApp (family, wallet, transaksi, dll)
        $this->call(MonjourSeeder::class);
    }
}
