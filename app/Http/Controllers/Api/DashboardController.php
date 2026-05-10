<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BillReminder;
use App\Models\Transaction;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * ==========================================================================
 * DashboardController — Data Ringkasan Dashboard
 * ==========================================================================
 *
 * Menyediakan semua data yang dibutuhkan halaman dashboard dalam 1 endpoint
 * efisien. Menggabungkan beberapa query menjadi satu response agar frontend
 * hanya perlu 1 request saat halaman dashboard dimuat.
 *
 * DATA YANG DIKEMBALIKAN:
 * - Summary cards: income/expense bulan ini + bulan lalu (untuk perbandingan)
 * - Wallet overview: semua wallet + progress budget
 * - Recent transactions: 10 transaksi terbaru
 * - Expense by wallet: untuk pie chart
 * - Monthly trend: income vs expense 6 bulan terakhir (bar chart)
 * - Upcoming bills: tagihan jatuh tempo dalam 7 hari
 * - Budget alerts: wallet yang melebihi threshold
 *
 * @tags Dashboard
 */
class DashboardController extends Controller
{
  /**
   * Ambil semua data dashboard dalam satu response.
   *
   * Endpoint ini didesain agar frontend hanya perlu 1 API call saat
   * halaman dashboard dibuka — mengurangi latency dan complexity.
   */
  public function summary(Request $request): JsonResponse
  {
    $user = $request->user();
    $familyId = $user->familyMember->family_id;

    $now = Carbon::now();
    $startOfMonth = $now->copy()->startOfMonth()->toDateString();
    $endOfMonth = $now->copy()->endOfMonth()->toDateString();
    $startOfLastMonth = $now->copy()->subMonth()->startOfMonth()->toDateString();
    $endOfLastMonth = $now->copy()->subMonth()->endOfMonth()->toDateString();

    // ==================== 1. SUMMARY BULAN INI ====================
    // income/expense murni (tanpa transfer) + transfer sebagai baris terpisah.
    // Kenapa dipisah? Transfer = pindah kantong, bukan uang baru masuk/keluar
    // keluarga. Kalau digabung ke income, total income jadi double-count.

    $thisMonth = Transaction::where('family_id', $familyId)
      ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
      ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expense,
                COALESCE(SUM(CASE WHEN type = 'transfer_in' THEN amount ELSE 0 END), 0) as transfer_in,
                COALESCE(SUM(CASE WHEN type = 'transfer_out' THEN amount ELSE 0 END), 0) as transfer_out
            ")
      ->first();

    // ==================== 2. SUMMARY BULAN LALU (perbandingan) ====================

    $lastMonth = Transaction::where('family_id', $familyId)
      ->whereBetween('transaction_date', [$startOfLastMonth, $endOfLastMonth])
      ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expense,
                COALESCE(SUM(CASE WHEN type = 'transfer_in' THEN amount ELSE 0 END), 0) as transfer_in,
                COALESCE(SUM(CASE WHEN type = 'transfer_out' THEN amount ELSE 0 END), 0) as transfer_out
            ")
      ->first();

    // ==================== 3. WALLET OVERVIEW ====================
    // Semua wallet aktif + pengeluaran bulan ini per wallet

    $wallets = Wallet::where('family_id', $familyId)
      ->where('is_active', true)
      ->orderByDesc('is_pinned')
      ->orderBy('name')
      ->get()
      ->map(function ($wallet) use ($familyId, $startOfMonth, $endOfMonth) {
        // Agregasi 4 tipe sekaligus dengan 1 query — lebih efisien daripada 4 query terpisah.
        $totals = Transaction::where('family_id', $familyId)
          ->where('wallet_id', $wallet->id)
          ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
          ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expense,
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income,
                COALESCE(SUM(CASE WHEN type = 'transfer_in' THEN amount ELSE 0 END), 0) as transfer_in,
                COALESCE(SUM(CASE WHEN type = 'transfer_out' THEN amount ELSE 0 END), 0) as transfer_out
          ")
          ->first();

        $spent = (float) $totals->expense;
        $income = (float) $totals->income;
        $transferIn = (float) $totals->transfer_in;
        $transferOut = (float) $totals->transfer_out;

        // ==================== SALDO KUMULATIF WALLET ====================
        // Hitung saldo wallet mirip rekening bank: semua transaksi sejak awal,
        // ditambah initial_balance. Ini yang ditampilkan di kartu dashboard
        // sebagai "saldo" masing-masing wallet.
        $allTimeTotals = Transaction::where('family_id', $familyId)
          ->where('wallet_id', $wallet->id)
          ->selectRaw("
            COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expense,
            COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income,
            COALESCE(SUM(CASE WHEN type = 'transfer_in' THEN amount ELSE 0 END), 0) as transfer_in,
            COALESCE(SUM(CASE WHEN type = 'transfer_out' THEN amount ELSE 0 END), 0) as transfer_out
          ")
          ->first();

        $initialBalance = (float) ($wallet->initial_balance ?? 0);
        $cumulativeBalance = $initialBalance
          + (float) $allTimeTotals->income
          + (float) $allTimeTotals->transfer_in
          - (float) $allTimeTotals->expense
          - (float) $allTimeTotals->transfer_out;

        // Ambil budget (override atau default)
        $budget = $wallet->type === 'regular' ? ($wallet->default_budget ?? 0) : 0;
        $budgetOverride = $wallet->budgets()
          ->where('year', Carbon::now()->year)
          ->where('month', Carbon::now()->month)
          ->first();

        if ($budgetOverride) {
          $budget = $budgetOverride->amount;
        }

        $percentage = $budget > 0 ? round(($spent / $budget) * 100) : 0;

        return [
          'id' => $wallet->id,
          'name' => $wallet->name,
          'type' => $wallet->type,
          'color' => $wallet->color,
          'icon' => $wallet->icon,
          'is_pinned' => $wallet->is_pinned,
          'default_budget' => (float) $wallet->default_budget,
          'initial_balance' => $initialBalance,
          // Saldo kumulatif — mirip rekening bank (all-time, bukan bulan ini saja)
          'balance' => $cumulativeBalance,
          'savings_target' => (float) ($wallet->savings_target ?? 0),
          'alert_threshold' => $wallet->alert_threshold ?? 80,
          'current_month' => [
            'budget' => (float) $budget,
            'spent' => $spent,                 // hanya type=expense (untuk progress budget)
            'income' => $income,               // hanya type=income (gaji, bonus)
            'transfer_in' => $transferIn,      // uang masuk dari wallet lain
            'transfer_out' => $transferOut,    // uang keluar dipindah ke wallet lain
            // Saldo = income + transfer_in - expense - transfer_out
            // Ini yang biasanya mau dilihat user: "berapa sisa uang di kantong ini?"
            'balance' => $income + $transferIn - $spent - $transferOut,
            'remaining' => (float) ($budget - $spent),
            'percentage' => $percentage,
            'is_override' => $budgetOverride !== null,
          ],
        ];
      });

    // ==================== 4. PENGELUARAN PER WALLET (pie chart) ====================

    $expenseByWallet = Transaction::where('transactions.family_id', $familyId)
      ->where('transactions.type', 'expense')
      ->whereBetween('transactions.transaction_date', [$startOfMonth, $endOfMonth])
      ->join('wallets', 'transactions.wallet_id', '=', 'wallets.id')
      ->groupBy('wallets.id', 'wallets.name', 'wallets.color')
      ->select(
        'wallets.id',
        'wallets.name',
        'wallets.color',
        DB::raw('SUM(transactions.amount) as total')
      )
      ->orderByDesc('total')
      ->get();

    // ==================== 5. TREND 6 BULAN (bar chart) ====================

    $monthlyTrend = [];
    for ($i = 5; $i >= 0; $i--) {
      $month = $now->copy()->subMonths($i);
      $start = $month->copy()->startOfMonth()->toDateString();
      $end = $month->copy()->endOfMonth()->toDateString();

      $data = Transaction::where('family_id', $familyId)
        ->whereBetween('transaction_date', [$start, $end])
        ->selectRaw("
                    COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income,
                    COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expense
                ")
        ->first();

      $monthlyTrend[] = [
        'month' => $month->translatedFormat('M Y'),
        'month_short' => $month->translatedFormat('M'),
        'income' => (float) $data->income,
        'expense' => (float) $data->expense,
      ];
    }

    // ==================== 6. TRANSAKSI TERBARU ====================

    $recentTransactions = Transaction::where('family_id', $familyId)
      ->with(['wallet:id,name,color,icon', 'user:id,name'])
      ->orderByDesc('transaction_date')
      ->orderByDesc('created_at')
      ->limit(10)
      ->get();

    // ==================== 7. TAGIHAN MENDATANG (7 hari) ====================

    $today = (int) $now->format('d');
    $daysInMonth = (int) $now->format('t');

    // Ambil bill yang jatuh tempo dalam 7 hari ke depan
    $upcomingBills = BillReminder::where('family_id', $familyId)
      ->where('is_active', true)
      ->with('wallet:id,name,color,icon')
      ->get()
      ->filter(function ($bill) use ($today, $daysInMonth) {
        $dueDay = min($bill->due_day, $daysInMonth);
        $daysUntilDue = $dueDay - $today;

        // Jika sudah lewat bulan ini, hitung ke bulan depan
        if ($daysUntilDue < 0) {
          $daysUntilDue += $daysInMonth;
        }

        return $daysUntilDue >= 0 && $daysUntilDue <= 7;
      })
      ->map(function ($bill) use ($today, $daysInMonth) {
        $dueDay = min($bill->due_day, $daysInMonth);
        $daysUntilDue = $dueDay - $today;
        if ($daysUntilDue < 0) $daysUntilDue += $daysInMonth;

        return [
          'id' => $bill->id,
          'name' => $bill->name,
          'amount' => (float) ($bill->amount ?? 0),
          'due_day' => $bill->due_day,
          'days_until_due' => $daysUntilDue,
          'wallet' => $bill->wallet ? [
            'id' => $bill->wallet->id,
            'name' => $bill->wallet->name,
            'color' => $bill->wallet->color,
          ] : null,
        ];
      })
      ->sortBy('days_until_due')
      ->values();

    // ==================== 8. BUDGET ALERTS ====================

    $budgetAlerts = $wallets
      ->filter(fn($w) => $w['type'] === 'regular'
        && $w['current_month']['budget'] > 0
        && $w['current_month']['percentage'] >= $w['alert_threshold'])
      ->map(fn($w) => [
        'id' => $w['id'],
        'name' => $w['name'],
        'color' => $w['color'],
        'icon' => $w['icon'],
        'budget' => $w['current_month']['budget'],
        'spent' => $w['current_month']['spent'],
        'percentage' => $w['current_month']['percentage'],
      ])
      ->values();

    // ==================== RESPONSE ====================

    return response()->json([
      'status' => 'success',
      'data' => [
        'summary' => [
          'income_this_month' => (float) $thisMonth->income,
          'expense_this_month' => (float) $thisMonth->expense,
          'net_this_month' => (float) ($thisMonth->income - $thisMonth->expense),
          'income_last_month' => (float) $lastMonth->income,
          'expense_last_month' => (float) $lastMonth->expense,
          // Transfer antar wallet — transfer_in biasanya == transfer_out (paired).
          // Ditampilkan supaya user tahu berapa aktivitas pindah-kantong bulan ini.
          'transfer_this_month' => (float) $thisMonth->transfer_in,
          'transfer_last_month' => (float) $lastMonth->transfer_in,
          'wallet_count' => $wallets->count(),
        ],
        'wallets' => $wallets->values(),
        'expense_by_wallet' => $expenseByWallet,
        'monthly_trend' => $monthlyTrend,
        'recent_transactions' => $recentTransactions,
        'upcoming_bills' => $upcomingBills,
        'budget_alerts' => $budgetAlerts,
      ],
    ]);
  }
}
