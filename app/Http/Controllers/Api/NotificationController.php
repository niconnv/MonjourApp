<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Transaction;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ==========================================================================
 * NotificationController — Notifikasi In-App
 * ==========================================================================
 *
 * Mengelola notifikasi untuk anggota keluarga:
 * - Daftar notifikasi (paginated)
 * - Jumlah belum dibaca (untuk badge bell)
 * - Tandai sudah dibaca (single / semua)
 * - Generate notifikasi budget alert secara manual
 *
 * TIPE NOTIFIKASI:
 * - budget_alert    : wallet mendekati/melebihi budget bulanan
 * - bill_reminder   : tagihan jatuh tempo dalam X hari
 * - monthly_summary : rekap keuangan akhir bulan
 *
 * TARGETING:
 * - user_id = null → notifikasi ditampilkan ke semua anggota keluarga
 * - user_id = UUID → hanya untuk user tertentu
 *
 * @tags Notifications
 */
class NotificationController extends Controller
{
  /**
   * Daftar notifikasi user (paginated).
   *
   * Query params:
   * - filter : 'unread' (default: semua)
   * - per_page : jumlah per halaman (default: 20)
   */
  public function index(Request $request): JsonResponse
  {
    $user = $request->user();
    $familyId = $user->familyMember->family_id;

    $query = Notification::where('family_id', $familyId)
      ->where(function ($q) use ($user) {
        // Tampilkan notifikasi untuk user ini ATAU untuk semua anggota
        $q->whereNull('user_id')
          ->orWhere('user_id', $user->id);
      })
      ->orderByDesc('created_at');

    // Filter hanya belum dibaca
    if ($request->input('filter') === 'unread') {
      $query->whereNull('read_at');
    }

    $perPage = (int) $request->input('per_page', 20);
    $notifications = $query->paginate($perPage);

    return response()->json([
      'status' => 'success',
      'data' => $notifications->items(),
      'meta' => [
        'current_page' => $notifications->currentPage(),
        'per_page' => $notifications->perPage(),
        'total' => $notifications->total(),
        'last_page' => $notifications->lastPage(),
      ],
    ]);
  }

  /**
   * Jumlah notifikasi belum dibaca (untuk badge bell di topbar).
   */
  public function unreadCount(Request $request): JsonResponse
  {
    $user = $request->user();
    $familyId = $user->familyMember->family_id;

    $count = Notification::where('family_id', $familyId)
      ->where(function ($q) use ($user) {
        $q->whereNull('user_id')
          ->orWhere('user_id', $user->id);
      })
      ->whereNull('read_at')
      ->count();

    return response()->json([
      'status' => 'success',
      'data' => ['count' => $count],
    ]);
  }

  /**
   * Tandai 1 notifikasi sebagai sudah dibaca.
   */
  public function markAsRead(Request $request, string $id): JsonResponse
  {
    $user = $request->user();
    $familyId = $user->familyMember->family_id;

    $notification = Notification::where('family_id', $familyId)
      ->where('id', $id)
      ->firstOrFail();

    $notification->markAsRead();

    return response()->json([
      'status' => 'success',
      'message' => 'Notifikasi ditandai sudah dibaca.',
    ]);
  }

  /**
   * Tandai SEMUA notifikasi sebagai sudah dibaca.
   */
  public function markAllAsRead(Request $request): JsonResponse
  {
    $user = $request->user();
    $familyId = $user->familyMember->family_id;

    Notification::where('family_id', $familyId)
      ->where(function ($q) use ($user) {
        $q->whereNull('user_id')
          ->orWhere('user_id', $user->id);
      })
      ->whereNull('read_at')
      ->update(['read_at' => now()]);

    return response()->json([
      'status' => 'success',
      'message' => 'Semua notifikasi ditandai sudah dibaca.',
    ]);
  }

  /**
   * Generate notifikasi budget alert secara manual.
   *
   * Berguna untuk testing atau trigger manual dari dashboard.
   * Di production, ini dijalankan otomatis via scheduler.
   */
  public function generate(Request $request): JsonResponse
  {
    $user = $request->user();
    $familyId = $user->familyMember->family_id;

    $generated = $this->generateBudgetAlerts($familyId);

    return response()->json([
      'status' => 'success',
      'message' => "Berhasil generate {$generated} notifikasi.",
      'data' => ['count' => $generated],
    ]);
  }

  /**
   * Generate budget alert notifications untuk keluarga.
   *
   * Cek semua wallet → jika pengeluaran >= threshold% budget, buat notifikasi.
   * Hanya buat jika belum ada notifikasi serupa hari ini (avoid spam).
   */
  public static function generateBudgetAlerts(string $familyId): int
  {
    $now = Carbon::now();
    $startOfMonth = $now->copy()->startOfMonth()->toDateString();
    $endOfMonth = $now->copy()->endOfMonth()->toDateString();
    $today = $now->toDateString();
    $count = 0;

    $wallets = Wallet::where('family_id', $familyId)
      ->where('is_active', true)
      ->where('type', 'regular')
      ->get();

    foreach ($wallets as $wallet) {
      $budget = $wallet->default_budget ?? 0;

      // Cek budget override
      $override = $wallet->budgets()
        ->where('year', $now->year)
        ->where('month', $now->month)
        ->first();
      if ($override) $budget = $override->amount;

      if ($budget <= 0) continue;

      $spent = Transaction::where('family_id', $familyId)
        ->where('wallet_id', $wallet->id)
        ->where('type', 'expense')
        ->whereBetween('transaction_date', [$startOfMonth, $endOfMonth])
        ->sum('amount');

      $percentage = round(($spent / $budget) * 100);
      $threshold = $wallet->alert_threshold ?? 80;

      if ($percentage >= $threshold) {
        // Cek apakah sudah ada notifikasi serupa hari ini
        $exists = Notification::where('family_id', $familyId)
          ->where('type', 'budget_alert')
          ->whereDate('created_at', $today)
          ->where('data->wallet_id', $wallet->id)
          ->exists();

        if (!$exists) {
          $status = $percentage >= 100 ? 'melebihi' : 'mendekati';

          Notification::create([
            'family_id' => $familyId,
            'user_id' => null, // untuk semua anggota
            'type' => 'budget_alert',
            'title' => "Budget {$wallet->name} {$status} batas!",
            'body' => "Pengeluaran {$wallet->name} sudah {$percentage}% dari budget (Rp " . number_format($spent, 0, ',', '.') . " / Rp " . number_format($budget, 0, ',', '.') . ").",
            'data' => [
              'wallet_id' => $wallet->id,
              'wallet_name' => $wallet->name,
              'wallet_color' => $wallet->color,
              'spent' => (float) $spent,
              'budget' => (float) $budget,
              'percentage' => $percentage,
            ],
          ]);
          $count++;
        }
      }
    }

    return $count;
  }
}
