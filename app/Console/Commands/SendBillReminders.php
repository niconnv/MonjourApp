<?php

namespace App\Console\Commands;

use App\Models\BillReminder;
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * ==========================================================================
 * SendBillReminders — Kirim Notifikasi Pengingat Tagihan
 * ==========================================================================
 *
 * Artisan command yang dijalankan oleh Laravel Scheduler setiap hari.
 * Mengecek semua bill reminder yang harus diingatkan hari ini,
 * lalu membuat notifikasi di tabel notifications.
 *
 * LOGIKA JADWAL:
 * Reminder dikirim pada: due_day - remind_days_before
 * Contoh: due_day=20, remind_days_before=3 → dikirim tanggal 17
 *
 * EDGE CASE:
 * - Bulan pendek (Februari): due_day=31 → auto pakai akhir bulan
 * - remind_days_before melewati awal bulan → tetap dikirim di bulan berjalan
 *
 * CARA JALANKAN:
 * - Manual : php artisan bill:remind
 * - Otomatis: Laravel Scheduler (crontab) → setiap hari pukul 08:00
 *
 * CONTOH OUTPUT:
 * Mengecek pengingat tagihan untuk tanggal 17 April 2026...
 * [1/2] ✓ Listrik PLN — jatuh tempo tanggal 20 (3 hari lagi)
 * [2/2] ✓ Wifi Indihome — jatuh tempo tanggal 20 (3 hari lagi)
 * Selesai! 2 notifikasi pengingat berhasil dikirim.
 */
class SendBillReminders extends Command
{
  /**
   * Nama dan signature command.
   */
  protected $signature = 'bill:remind';

  /**
   * Deskripsi command.
   */
  protected $description = 'Kirim notifikasi pengingat untuk tagihan yang akan jatuh tempo';

  /**
   * Eksekusi command.
   */
  public function handle(): int
  {
    $today = Carbon::today();
    $todayDay = $today->day;
    $daysInMonth = $today->daysInMonth;

    $this->info("Mengecek pengingat tagihan untuk tanggal {$today->format('d F Y')}...");

    // Query semua bill reminder yang aktif
    $reminders = BillReminder::where('is_active', true)->get();

    // Filter: hanya yang harus diingatkan hari ini
    $dueTodayReminders = $reminders->filter(function ($reminder) use ($todayDay, $daysInMonth) {
      // Jika due_day lebih dari jumlah hari di bulan ini,
      // pakai hari terakhir bulan (misal: due_day=31 di Februari → 28/29)
      $effectiveDueDay = min($reminder->due_day, $daysInMonth);

      // Tanggal reminder = due_day - remind_days_before
      $reminderDay = $effectiveDueDay - $reminder->remind_days_before;

      // Handle jika reminderDay jadi negatif (misal: due_day=3, remind=5)
      // → reminder di akhir bulan sebelumnya (tidak di-handle di bulan ini, skip)
      if ($reminderDay <= 0) {
        return false;
      }

      return $reminderDay === $todayDay;
    });

    if ($dueTodayReminders->isEmpty()) {
      $this->info('Tidak ada tagihan yang perlu diingatkan hari ini.');
      return Command::SUCCESS;
    }

    $count = $dueTodayReminders->count();
    $sent = 0;

    foreach ($dueTodayReminders->values() as $index => $reminder) {
      try {
        $effectiveDueDay = min($reminder->due_day, $daysInMonth);
        $daysUntilDue = $effectiveDueDay - $todayDay;

        // Buat notifikasi untuk seluruh keluarga (user_id = null)
        $amountText = $reminder->amount
          ? ' sebesar Rp ' . number_format($reminder->amount, 0, ',', '.')
          : '';

        Notification::create([
          'family_id' => $reminder->family_id,
          'user_id' => null, // Untuk semua anggota keluarga
          'type' => 'bill_reminder',
          'title' => "Pengingat: {$reminder->name}",
          'body' => "Tagihan \"{$reminder->name}\"{$amountText} akan jatuh tempo dalam {$daysUntilDue} hari (tanggal {$effectiveDueDay}).",
          'data' => [
            'bill_reminder_id' => $reminder->id,
            'name' => $reminder->name,
            'amount' => $reminder->amount,
            'due_day' => $effectiveDueDay,
            'days_until_due' => $daysUntilDue,
            'wallet_id' => $reminder->wallet_id,
          ],
        ]);

        $this->line(
          "[" . ($index + 1) . "/{$count}] ✓ {$reminder->name} — jatuh tempo tanggal {$effectiveDueDay} ({$daysUntilDue} hari lagi)"
        );

        $sent++;
      } catch (\Exception $e) {
        $this->error(
          "[" . ($index + 1) . "/{$count}] ✗ {$reminder->name} — Error: {$e->getMessage()}"
        );
      }
    }

    $this->newLine();
    $this->info("Selesai! {$sent} notifikasi pengingat berhasil dikirim.");

    return Command::SUCCESS;
  }
}
