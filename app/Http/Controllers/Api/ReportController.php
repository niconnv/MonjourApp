<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Wallet;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * ==========================================================================
 * ReportController — Laporan Keuangan Keluarga
 * ==========================================================================
 *
 * Menyediakan data laporan rekap keuangan dengan filter periode fleksibel
 * dan fitur export ke CSV.
 *
 * FITUR:
 * - Rekap per periode (bulan/tahun atau range tanggal custom)
 * - Budget vs realisasi per wallet
 * - Pengeluaran per wallet (pie chart)
 * - Tren harian (line chart)
 * - Perbandingan month-over-month
 * - Top 10 pengeluaran terbesar
 * - Export CSV
 * - Export PDF
 *
 * FILTER:
 * - month + year → rekap bulan tertentu (default: bulan ini)
 * - date_from + date_to → range custom
 *
 * @tags Reports
 */
class ReportController extends Controller
{
  /**
   * Data laporan lengkap untuk satu periode.
   *
   * Query parameters:
   * - month : 1-12 (default: bulan ini)
   * - year  : 2024-2099 (default: tahun ini)
   * - date_from : YYYY-MM-DD (override month/year jika diisi)
   * - date_to   : YYYY-MM-DD
   */
  public function index(Request $request): JsonResponse
  {
    $user = $request->user();
    $familyId = $user->familyMember->family_id;

    // Tentukan periode
    [$dateFrom, $dateTo, $periodLabel] = $this->resolvePeriod($request);

    // Periode bulan lalu (untuk perbandingan)
    $daysInPeriod = Carbon::parse($dateFrom)->diffInDays(Carbon::parse($dateTo)) + 1;
    $prevFrom = Carbon::parse($dateFrom)->subDays($daysInPeriod)->toDateString();
    $prevTo = Carbon::parse($dateFrom)->subDay()->toDateString();

    // ==================== 1. SUMMARY ====================

    $summary = Transaction::where('family_id', $familyId)
      ->whereBetween('transaction_date', [$dateFrom, $dateTo])
      ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expense,
                COUNT(*) as transaction_count
            ")
      ->first();

    $prevSummary = Transaction::where('family_id', $familyId)
      ->whereBetween('transaction_date', [$prevFrom, $prevTo])
      ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expense
            ")
      ->first();

    // ==================== 2. WALLET BREAKDOWN ====================

    $wallets = Wallet::where('family_id', $familyId)
      ->where('is_active', true)
      ->orderBy('name')
      ->get()
      ->map(function ($wallet) use ($familyId, $dateFrom, $dateTo) {
        $spent = Transaction::where('family_id', $familyId)
          ->where('wallet_id', $wallet->id)
          ->where('type', 'expense')
          ->whereBetween('transaction_date', [$dateFrom, $dateTo])
          ->sum('amount');

        $income = Transaction::where('family_id', $familyId)
          ->where('wallet_id', $wallet->id)
          ->where('type', 'income')
          ->whereBetween('transaction_date', [$dateFrom, $dateTo])
          ->sum('amount');

        // Budget (override atau default)
        $budget = $wallet->type === 'regular' ? ($wallet->default_budget ?? 0) : 0;
        $month = Carbon::parse($dateFrom)->month;
        $year = Carbon::parse($dateFrom)->year;
        $override = $wallet->budgets()
          ->where('year', $year)
          ->where('month', $month)
          ->first();
        if ($override) $budget = $override->amount;

        $percentage = $budget > 0 ? round(($spent / $budget) * 100) : 0;

        return [
          'id' => $wallet->id,
          'name' => $wallet->name,
          'type' => $wallet->type,
          'color' => $wallet->color,
          'icon' => $wallet->icon,
          'budget' => (float) $budget,
          'spent' => (float) $spent,
          'income' => (float) $income,
          'remaining' => (float) ($budget - $spent),
          'percentage' => $percentage,
        ];
      });

    // ==================== 3. EXPENSE BY WALLET (pie chart) ====================

    $expenseByWallet = Transaction::where('transactions.family_id', $familyId)
      ->where('transactions.type', 'expense')
      ->whereBetween('transactions.transaction_date', [$dateFrom, $dateTo])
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

    // ==================== 4. DAILY TREND (line chart) ====================

    $dailyTrend = Transaction::where('family_id', $familyId)
      ->whereBetween('transaction_date', [$dateFrom, $dateTo])
      ->groupBy('transaction_date')
      ->select(
        'transaction_date as date',
        DB::raw("COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income"),
        DB::raw("COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expense")
      )
      ->orderBy('transaction_date')
      ->get()
      ->map(fn($row) => [
        'date' => $row->date,
        'date_label' => Carbon::parse($row->date)->translatedFormat('d M'),
        'income' => (float) $row->income,
        'expense' => (float) $row->expense,
      ]);

    // ==================== 5. TOP 10 PENGELUARAN ====================

    $topExpenses = Transaction::where('family_id', $familyId)
      ->where('type', 'expense')
      ->whereBetween('transaction_date', [$dateFrom, $dateTo])
      ->with(['wallet:id,name,color,icon', 'user:id,name'])
      ->orderByDesc('amount')
      ->limit(10)
      ->get();

    // ==================== RESPONSE ====================

    return response()->json([
      'status' => 'success',
      'data' => [
        'period' => [
          'from' => $dateFrom,
          'to' => $dateTo,
          'label' => $periodLabel,
        ],
        'summary' => [
          'income' => (float) $summary->income,
          'expense' => (float) $summary->expense,
          'net' => (float) ($summary->income - $summary->expense),
          'transaction_count' => (int) $summary->transaction_count,
          'prev_income' => (float) $prevSummary->income,
          'prev_expense' => (float) $prevSummary->expense,
        ],
        'wallet_breakdown' => $wallets,
        'expense_by_wallet' => $expenseByWallet,
        'daily_trend' => $dailyTrend,
        'top_expenses' => $topExpenses,
      ],
    ]);
  }

  /**
   * Export transaksi ke CSV.
   *
   * Filter sama dengan endpoint index.
   * Menggunakan StreamedResponse agar memory-efficient (tidak load semua ke RAM).
   */
  public function exportCsv(Request $request): StreamedResponse
  {
    $user = $request->user();
    $familyId = $user->familyMember->family_id;

    [$dateFrom, $dateTo, $periodLabel] = $this->resolvePeriod($request);

    $filename = 'laporan_' . str_replace(' ', '_', strtolower($periodLabel)) . '.csv';

    return response()->streamDownload(function () use ($familyId, $dateFrom, $dateTo) {
      $handle = fopen('php://output', 'w');

      // BOM untuk Excel UTF-8
      fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

      // Header CSV
      fputcsv($handle, [
        'Tanggal',
        'Deskripsi',
        'Tipe',
        'Jumlah',
        'Dompet',
        'Dicatat Oleh',
        'Catatan',
      ]);

      // Query chunk agar hemat memory
      Transaction::where('family_id', $familyId)
        ->whereBetween('transaction_date', [$dateFrom, $dateTo])
        ->with(['wallet:id,name', 'user:id,name'])
        ->orderBy('transaction_date')
        ->orderBy('created_at')
        ->chunk(200, function ($transactions) use ($handle) {
          foreach ($transactions as $tx) {
            fputcsv($handle, [
              $tx->transaction_date->format('Y-m-d'),
              $tx->description,
              $tx->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
              $tx->amount,
              $tx->wallet?->name ?? '-',
              $tx->user?->name ?? '-',
              $tx->note ?? '',
            ]);
          }
        });

      fclose($handle);
    }, $filename, [
      'Content-Type' => 'text/csv; charset=UTF-8',
    ]);
  }

  /**
   * Export laporan ke PDF.
   *
   * Menggunakan package barryvdh/laravel-dompdf untuk render Blade ke PDF.
   *
   * CARA KERJA:
   * 1. Ambil semua data yang dibutuhkan (ringkasan, wallet, transaksi)
   * 2. Render Blade view 'reports.pdf' jadi HTML
   * 3. DomPDF konversi HTML → PDF
   * 4. Response: download file PDF
   *
   * Filter sama dengan endpoint index (month, year, date_from, date_to).
   */
  public function exportPdf(Request $request): Response
  {
    $user = $request->user();
    $familyMember = $user->familyMember;
    $familyId = $familyMember->family_id;
    $family = $familyMember->family;

    [$dateFrom, $dateTo, $periodLabel] = $this->resolvePeriod($request);

    // Ringkasan periode (pemasukan, pengeluaran, jumlah transaksi)
    $summary = Transaction::where('family_id', $familyId)
      ->whereBetween('transaction_date', [$dateFrom, $dateTo])
      ->selectRaw("
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) as income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) as expense,
                COUNT(*) as transaction_count
            ")
      ->first();

    // Budget vs realisasi per wallet (sama logic dengan method index)
    $wallets = Wallet::where('family_id', $familyId)
      ->where('is_active', true)
      ->orderBy('name')
      ->get()
      ->map(function ($wallet) use ($familyId, $dateFrom, $dateTo) {
        $spent = Transaction::where('family_id', $familyId)
          ->where('wallet_id', $wallet->id)
          ->where('type', 'expense')
          ->whereBetween('transaction_date', [$dateFrom, $dateTo])
          ->sum('amount');

        $budget = $wallet->type === 'regular' ? ($wallet->default_budget ?? 0) : 0;
        $month = Carbon::parse($dateFrom)->month;
        $year = Carbon::parse($dateFrom)->year;
        $override = $wallet->budgets()
          ->where('year', $year)
          ->where('month', $month)
          ->first();
        if ($override) $budget = $override->amount;

        $percentage = $budget > 0 ? round(($spent / $budget) * 100) : 0;

        return [
          'name' => $wallet->name,
          'budget' => (float) $budget,
          'spent' => (float) $spent,
          'remaining' => (float) ($budget - $spent),
          'percentage' => $percentage,
        ];
      });

    // Daftar transaksi lengkap di periode (untuk tabel detail di PDF)
    // Catatan: untuk periode besar (ribuan transaksi), pertimbangkan pagination/limit.
    $transactions = Transaction::where('family_id', $familyId)
      ->whereBetween('transaction_date', [$dateFrom, $dateTo])
      ->with(['wallet:id,name', 'user:id,name'])
      ->orderBy('transaction_date')
      ->orderBy('created_at')
      ->get();

    // Render Blade ke PDF
    $pdf = Pdf::loadView('reports.pdf', [
      'family' => $family,
      'periodLabel' => $periodLabel,
      'dateFrom' => $dateFrom,
      'dateTo' => $dateTo,
      'summary' => $summary,
      'wallets' => $wallets,
      'transactions' => $transactions,
      'generatedAt' => Carbon::now('Asia/Jakarta')->translatedFormat('d F Y, H:i') . ' WIB',
    ])->setPaper('a4', 'portrait');

    $filename = 'laporan_' . str_replace(' ', '_', strtolower($periodLabel)) . '.pdf';

    // download() = force download; pakai stream() jika ingin preview di browser
    return $pdf->download($filename);
  }

    // ==================== HELPER ====================

  /**
   * Tentukan periode berdasarkan query parameter.
   *
   * Prioritas:
   * 1. date_from + date_to → range custom
   * 2. month + year → bulan tertentu
   * 3. Default → bulan ini
   *
   * @return array [dateFrom, dateTo, periodLabel]
   */
  private function resolvePeriod(Request $request): array
  {
    if ($request->filled('date_from') && $request->filled('date_to')) {
      $from = $request->date_from;
      $to = $request->date_to;
      $label = Carbon::parse($from)->translatedFormat('d M Y') . ' - ' . Carbon::parse($to)->translatedFormat('d M Y');
      return [$from, $to, $label];
    }

    $month = (int) $request->input('month', Carbon::now()->month);
    $year = (int) $request->input('year', Carbon::now()->year);
    $date = Carbon::createFromDate($year, $month, 1);

    return [
      $date->startOfMonth()->toDateString(),
      $date->copy()->endOfMonth()->toDateString(),
      $date->translatedFormat('F Y'),
    ];
  }
}
