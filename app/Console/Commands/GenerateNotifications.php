<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\NotificationController;
use App\Models\BillReminder;
use App\Models\Family;
use App\Models\Notification;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * ==========================================================================
 * GenerateNotifications — Auto-Generate Notifikasi Harian
 * ==========================================================================
 *
 * Command yang dijalankan oleh scheduler setiap hari untuk:
 * 1. Generate budget alerts (wallet yang mendekati/melebihi budget)
 * 2. Generate bill reminders (tagihan jatuh tempo dalam X hari)
 * 3. Generate monthly summary (tanggal 1 setiap bulan)
 *
 * USAGE:
 *   php artisan notifications:generate
 *
 * SCHEDULER:
 *   $schedule->command('notifications:generate')->dailyAt('08:00');
 */
class GenerateNotifications extends Command
{
  protected $signature = 'notifications:generate';
  protected $description = 'Generate notifikasi harian: budget alerts, bill reminders & monthly summary';

  public function handle(): int
  {
    $this->info('Memulai generate notifikasi...');

    $families = Family::all();
    $totalBudgetAlerts = 0;
    $totalBillReminders = 0;
    $totalMonthlySummary = 0;

    foreach ($families as $family) {
      // 1. Budget alerts
      $budgetCount = NotificationController::generateBudgetAlerts($family->id);
      $totalBudgetAlerts += $budgetCount;

      // 2. Bill reminders
      $billCount = $this->generateBillReminders($family->id);
      $totalBillReminders += $billCount;

      // 3. Monthly summary (hanya tanggal 1)
      if (Carbon::now()->day === 1) {
        $summaryCount = $this->generateMonthlySummary($family->id);
        $totalMonthlySummary += $summaryCount;
      }
    }

    $this->info("Selesai! Budget alerts: {$totalBudgetAlerts}, Bill reminders: {$totalBillReminders}, Monthly summaries: {$totalMonthlySummary}");

    return self::SUCCESS;
  }

  /**
   * Generate bill reminder notifications.
   *
   * Cek semua bill aktif → jika jatuh tempo dalam remind_days_before,
   * buat notifikasi. Hanya buat jika belum ada notifikasi serupa hari ini.
   */
  private function generateBillReminders(string $familyId): int
  {
    $now = Carbon::now();
    $today = (int) $now->format('d');
    $daysInMonth = (int) $now->format('t');
    $count = 0;

    $bills = BillReminder::where('family_id', $familyId)
      ->where('is_active', true)
      ->get();

    foreach ($bills as $bill) {
      $dueDay = min($bill->due_day, $daysInMonth);
      $daysUntilDue = $dueDay - $today;
      if ($daysUntilDue < 0) $daysUntilDue += $daysInMonth;

      $remindDays = $bill->remind_days_before ?? 3;

      if ($daysUntilDue <= $remindDays && $daysUntilDue >= 0) {
        // Cek duplikasi hari ini
        $exists = Notification::where('family_id', $familyId)
          ->where('type', 'bill_reminder')
          ->whereDate('created_at', $now->toDateString())
          ->where('data->bill_id', $bill->id)
          ->exists();

        if (!$exists) {
          $urgency = $daysUntilDue === 0 ? 'HARI INI!' : ($daysUntilDue === 1 ? 'besok' : "{$daysUntilDue} hari lagi");
          $amountText = $bill->amount ? ' (Rp ' . number_format($bill->amount, 0, ',', '.') . ')' : '';

          Notification::create([
            'family_id' => $familyId,
            'user_id' => null,
            'type' => 'bill_reminder',
            'title' => "Tagihan {$bill->name} jatuh tempo {$urgency}",
            'body' => "{$bill->name}{$amountText} jatuh tempo tanggal {$dueDay}.",
            'data' => [
              'bill_id' => $bill->id,
              'bill_name' => $bill->name,
              'amount' => (float) ($bill->amount ?? 0),
              'due_day' => $bill->due_day,
              'days_until_due' => $daysUntilDue,
            ],
          ]);
          $count++;
        }
      }
    }

    return $count;
  }

  /**
   * Generate monthly summary notification.
   *
   * Dijalankan hanya pada tanggal 1 setiap bulan.
   * Merangkum pemasukan & pengeluaran bulan sebelumnya.
   */
  private function generateMonthlySummary(string $familyId): int
  {
    $now = Carbon::now();
    $lastMonth = $now->copy()->subMonth();
    $startOfLastMonth = $lastMonth->copy()->startOfMonth()->toDateString();
    $endOfLastMonth = $lastMonth->copy()->endOfMonth()->toDateString();
    $monthName = $lastMonth->translatedFormat('F Y');

    // Cek duplikasi
    $exists = Notification::where('family_id', $familyId)
      ->where('type', 'monthly_summary')
      ->whereMonth('created_at', $now->month)
      ->whereYear('created_at', $now->year)
      ->exists();

    if ($exists) return 0;

    // Hitung total pemasukan & pengeluaran bulan lalu
    $income = Transaction::where('family_id', $familyId)
      ->where('type', 'income')
      ->whereBetween('transaction_date', [$startOfLastMonth, $endOfLastMonth])
      ->sum('amount');

    $expense = Transaction::where('family_id', $familyId)
      ->where('type', 'expense')
      ->whereBetween('transaction_date', [$startOfLastMonth, $endOfLastMonth])
      ->sum('amount');

    $balance = $income - $expense;
    $balanceText = $balance >= 0 ? 'surplus' : 'defisit';

    // Bandingkan dengan 2 bulan lalu
    $twoMonthsAgo = $now->copy()->subMonths(2);
    $startOf2MonthsAgo = $twoMonthsAgo->copy()->startOfMonth()->toDateString();
    $endOf2MonthsAgo = $twoMonthsAgo->copy()->endOfMonth()->toDateString();

    $prevExpense = Transaction::where('family_id', $familyId)
      ->where('type', 'expense')
      ->whereBetween('transaction_date', [$startOf2MonthsAgo, $endOf2MonthsAgo])
      ->sum('amount');

    $comparison = '';
    if ($prevExpense > 0) {
      $change = round((($expense - $prevExpense) / $prevExpense) * 100);
      if ($change > 0) {
        $comparison = " Naik {$change}% dari bulan sebelumnya.";
      } elseif ($change < 0) {
        $comparison = " Hemat " . abs($change) . "% dari bulan sebelumnya.";
      } else {
        $comparison = " Sama dengan bulan sebelumnya.";
      }
    }

    Notification::create([
      'family_id' => $familyId,
      'user_id' => null,
      'type' => 'monthly_summary',
      'title' => "Rekap {$monthName}",
      'body' => "Pemasukan Rp " . number_format($income, 0, ',', '.') .
        ", Pengeluaran Rp " . number_format($expense, 0, ',', '.') .
        " ({$balanceText} Rp " . number_format(abs($balance), 0, ',', '.') . ").{$comparison}",
      'data' => [
        'month' => $lastMonth->month,
        'year' => $lastMonth->year,
        'income' => (float) $income,
        'expense' => (float) $expense,
        'balance' => (float) $balance,
        'prev_expense' => (float) $prevExpense,
      ],
    ]);

    return 1;
  }
}
