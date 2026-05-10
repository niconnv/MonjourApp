<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\RecurringTransactionController;
use App\Models\RecurringTransaction;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * ==========================================================================
 * ProcessRecurringTransactions — Proses Transaksi Berulang Otomatis
 * ==========================================================================
 *
 * Artisan command yang dijalankan oleh Laravel Scheduler setiap hari.
 * Mengecek semua recurring transaction yang jatuh tempo hari ini,
 * lalu membuat transaksi nyata di tabel transactions.
 *
 * ALUR:
 * 1. Query recurring yang: is_active=true, next_due_date<=today, belum expired
 * 2. Untuk setiap recurring: panggil helper executeRecurring() di controller
 *    - income/expense: buat 1 transaksi tunggal
 *    - transfer      : buat pasangan transfer_out + transfer_in (lock saldo)
 * 3. Hitung next_due_date baru berdasarkan frequency
 * 4. Update last_executed_at
 *
 * PENANGANAN ERROR SALDO (transfer):
 * Kalau saldo asal tidak cukup saat eksekusi transfer, command TIDAK fail.
 * Row recurring di-skip — next_due_date TIDAK di-advance (supaya user bisa
 * isi dulu saldonya, lalu dijalankan ulang manual, atau menunggu saldo
 * cukup dan scheduler jalan besoknya). Error dicatat ke laravel.log.
 *
 * CARA JALANKAN:
 * - Manual : php artisan recurring:process
 * - Otomatis: Laravel Scheduler (crontab) → setiap hari pukul 00:00
 *
 * CONTOH OUTPUT:
 * Memproses 3 transaksi berulang...
 * [1/3] ✓ Gaji bulanan — Rp 10.000.000 (income)
 * [2/3] ⚠ Alokasi makan — SKIP: saldo dompet asal tidak cukup.
 * [3/3] ✓ Uang jajan harian — Rp 50.000 (expense)
 * Selesai! 2 transaksi berhasil, 1 dilewati.
 */
class ProcessRecurringTransactions extends Command
{
  /**
   * Nama dan signature command.
   * Dipanggil via: php artisan recurring:process
   */
  protected $signature = 'recurring:process';

  /**
   * Deskripsi command (tampil di php artisan list).
   */
  protected $description = 'Proses semua transaksi berulang yang jatuh tempo hari ini';

  /**
   * Eksekusi command.
   */
  public function handle(): int
  {
    $today = Carbon::today();

    // Query: recurring yang aktif, jatuh tempo hari ini atau sebelumnya, belum expired.
    $recurrings = RecurringTransaction::where('is_active', true)
      ->where('next_due_date', '<=', $today)
      ->where(function ($query) use ($today) {
        // end_date null = selamanya, atau end_date belum lewat.
        $query->whereNull('end_date')
          ->orWhere('end_date', '>=', $today);
      })
      ->get();

    if ($recurrings->isEmpty()) {
      $this->info('Tidak ada transaksi berulang yang perlu diproses hari ini.');
      return Command::SUCCESS;
    }

    $count = $recurrings->count();
    $this->info("Memproses {$count} transaksi berulang...");

    $processed = 0;
    $skipped = 0;

    foreach ($recurrings as $index => $recurring) {
      $label = "[" . ($index + 1) . "/{$count}]";

      try {
        // Helper shared dengan endpoint execute() — handle income/expense & transfer.
        RecurringTransactionController::executeRecurring($recurring, $today);

        // Hitung tanggal due date berikutnya (hanya advance kalau sukses).
        $nextDueDate = RecurringTransactionController::calculateNextDueDate($recurring);

        $recurring->update([
          'next_due_date' => $nextDueDate,
          'last_executed_at' => now(),
        ]);

        $formattedAmount = number_format($recurring->amount, 0, ',', '.');
        $this->line("{$label} ✓ {$recurring->description} — Rp {$formattedAmount} ({$recurring->type})");
        $processed++;
      } catch (RuntimeException $e) {
        // Saldo asal kurang untuk transfer → skip, jangan advance next_due_date.
        // User bisa isi saldo lalu jalankan manual via endpoint execute().
        if ($e->getCode() === RecurringTransactionController::INSUFFICIENT_BALANCE_CODE) {
          $this->warn("{$label} ⚠ {$recurring->description} — SKIP: saldo dompet asal tidak cukup.");
          Log::warning('Recurring transfer di-skip karena saldo kurang', [
            'recurring_id' => $recurring->id,
            'family_id' => $recurring->family_id,
            'amount' => $recurring->amount,
            'message' => $e->getMessage(),
          ]);
          $skipped++;
          continue;
        }
        // Error runtime lain — tampilkan + lanjut ke recurring berikutnya.
        $this->error("{$label} ✗ {$recurring->description} — Error: {$e->getMessage()}");
        Log::error('Gagal memproses recurring transaction', [
          'recurring_id' => $recurring->id,
          'error' => $e->getMessage(),
        ]);
      } catch (\Throwable $e) {
        // Error tak terduga — jangan fail seluruh scheduler, catat & lanjut.
        $this->error("{$label} ✗ {$recurring->description} — Error: {$e->getMessage()}");
        Log::error('Gagal memproses recurring transaction', [
          'recurring_id' => $recurring->id,
          'error' => $e->getMessage(),
          'trace' => $e->getTraceAsString(),
        ]);
      }
    }

    $this->newLine();
    $summary = "Selesai! {$processed} transaksi berhasil dibuat";
    if ($skipped > 0) {
      $summary .= ", {$skipped} dilewati";
    }
    $summary .= '.';
    $this->info($summary);

    return Command::SUCCESS;
  }
}
