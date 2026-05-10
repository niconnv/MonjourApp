<?php

/**
 * ==========================================================================
 * Console Routes — Scheduled Commands (Laravel Scheduler)
 * ==========================================================================
 *
 * File ini berisi definisi Artisan command dan jadwal eksekusi otomatis.
 *
 * CARA KERJA SCHEDULER:
 * 1. Server menjalankan cron job setiap menit: * * * * * php artisan schedule:run
 * 2. Laravel cek: ada command yang dijadwalkan untuk waktu ini?
 * 3. Jika ada, jalankan command tersebut
 *
 * COMMAND YANG DIJADWALKAN:
 * - recurring:process → Setiap hari pukul 00:00 (proses transaksi berulang)
 * - bill:remind       → Setiap hari pukul 08:00 (kirim pengingat tagihan)
 *
 * UNTUK DEVELOPMENT:
 * Jalankan manual jika ingin test tanpa menunggu cron:
 * - php artisan recurring:process
 * - php artisan bill:remind
 * - php artisan schedule:list    (lihat daftar jadwal)
 * - php artisan schedule:run     (jalankan semua yang dijadwalkan sekarang)
 */

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled Commands — Dijalankan otomatis oleh cron
|--------------------------------------------------------------------------
*/

// Proses transaksi berulang yang jatuh tempo hari ini
// Dijalankan setiap hari pukul 00:00 WIB
// Contoh: gaji bulanan, cicilan rumah, uang jajan harian
Schedule::command('recurring:process')
    ->daily()
    ->at('00:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/recurring.log'));

// Kirim notifikasi pengingat tagihan
// Dijalankan setiap hari pukul 08:00 WIB (pagi, agar user lihat notifikasi)
// Contoh: "Listrik PLN jatuh tempo 3 hari lagi"
Schedule::command('bill:remind')
    ->daily()
    ->at('08:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/bill-remind.log'));

// Generate notifikasi budget alert & bill reminder
// Dijalankan setiap hari pukul 08:00 WIB (setelah bill:remind)
Schedule::command('notifications:generate')
    ->daily()
    ->at('08:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/notifications.log'));

// Purge item trash (soft-deleted) yang usianya > 30 hari
// Dijalankan setiap hari pukul 03:00 WIB (jam sepi, load DB rendah)
Schedule::command('trash:purge')
    ->daily()
    ->at('03:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/trash-purge.log'));
