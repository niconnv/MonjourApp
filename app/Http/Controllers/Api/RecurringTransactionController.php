<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreRecurringTransactionRequest;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * ==========================================================================
 * RecurringTransactionController — Kelola Transaksi Berulang
 * ==========================================================================
 *
 * CRUD + toggle + execute untuk transaksi yang berjalan otomatis secara berkala.
 *
 * KONSEP:
 * Recurring transaction adalah "template" transaksi. Bukan transaksi sungguhan,
 * tapi blueprint yang akan dieksekusi oleh scheduler (atau manual) untuk
 * membuat transaksi nyata di tabel transactions.
 *
 * JENIS TEMPLATE:
 * - income   : Gaji bulanan, pendapatan rutin.
 * - expense  : Cicilan, langganan, pengeluaran rutin.
 * - transfer : Auto-budgeting — pindahkan dana dari 1 wallet ke wallet lain
 *              secara periodik. Menghasilkan PASANGAN transaksi transfer_out +
 *              transfer_in dengan transfer_group_id sama.
 *
 * FITUR:
 * - CRUD standar (list, create, show, update, delete)
 * - Toggle pause/resume (is_active)
 * - Execute manual (buat transaksi sekarang tanpa tunggu scheduler)
 *
 * ROLE AKSES:
 * - Semua anggota (admin/member/viewer) bisa melihat (index, show)
 * - Hanya admin yang bisa membuat, mengupdate, menghapus, toggle, dan execute
 *
 * @tags Recurring Transactions
 */
class RecurringTransactionController extends Controller
{
  /**
   * Exception code khusus untuk "saldo asal kurang" saat eksekusi transfer.
   * Dipakai agar scheduler bisa membedakan error saldo kurang (skip + log)
   * dari error lain (unexpected, perlu di-re-throw).
   */
  public const INSUFFICIENT_BALANCE_CODE = 4001;

  /**
   * List semua recurring transaction keluarga.
   *
   * Filter query parameters:
   * - type: income|expense|transfer
   * - frequency: daily|weekly|monthly|yearly
   * - is_active: 1|0
   * - wallet_id: UUID wallet tertentu
   * - sort: description|amount|next_due_date|created_at (default: next_due_date)
   * - order: asc|desc (default: asc)
   */
  public function index(Request $request): JsonResponse
  {
    $familyId = $request->user()->familyMember->family_id;

    $query = RecurringTransaction::where('family_id', $familyId)
      ->with([
        'wallet:id,name,color,icon',
        'toWallet:id,name,color,icon',
        'user:id,name',
      ]);

    // Filter: tipe transaksi (income/expense/transfer)
    if ($request->filled('type')) {
      $query->where('type', $request->type);
    }

    // Filter: frekuensi
    if ($request->filled('frequency')) {
      $query->where('frequency', $request->frequency);
    }

    // Filter: status aktif/paused
    if ($request->filled('is_active')) {
      $query->where('is_active', (bool) $request->is_active);
    }

    // Filter: wallet tertentu (match di wallet_id ATAU to_wallet_id supaya
    // user bisa lihat semua recurring yang menyentuh wallet terkait).
    if ($request->filled('wallet_id')) {
      $wid = $request->wallet_id;
      $query->where(function ($q) use ($wid) {
        $q->where('wallet_id', $wid)->orWhere('to_wallet_id', $wid);
      });
    }

    // Sorting
    $sort = $request->input('sort', 'next_due_date');
    $order = $request->input('order', 'asc');
    $allowedSorts = ['description', 'amount', 'next_due_date', 'created_at', 'frequency'];
    if (!in_array($sort, $allowedSorts)) $sort = 'next_due_date';

    $query->orderBy($sort, $order);

    $recurrings = $query->get();

    return response()->json([
      'status' => 'success',
      'data' => $recurrings,
    ]);
  }

  /**
   * Buat recurring transaction baru.
   *
   * Hanya admin yang bisa membuat. Field next_due_date otomatis diisi
   * sama dengan start_date (jadwal eksekusi pertama).
   *
   * Untuk type='transfer': validasi to_wallet_id sudah dilakukan di
   * StoreRecurringTransactionRequest (wajib, beda dari wallet_id, same family).
   */
  public function store(StoreRecurringTransactionRequest $request): JsonResponse
  {
    $user = $request->user();
    $familyId = $user->familyMember->family_id;

    $recurring = RecurringTransaction::create([
      'family_id' => $familyId,
      'user_id' => $user->id,
      ...$request->validated(),
      'next_due_date' => $request->start_date,
      'is_active' => true,
    ]);

    // Muat relasi untuk response (toWallet hanya ada kalau transfer).
    $recurring->load([
      'wallet:id,name,color,icon',
      'toWallet:id,name,color,icon',
      'user:id,name',
    ]);

    // Log aktivitas — bedakan deskripsi untuk transfer vs income/expense.
    $logDescription = $recurring->type === 'transfer'
      ? "{$user->name} membuat transfer otomatis \"{$recurring->description}\" ({$recurring->frequency})"
      : "{$user->name} membuat transaksi berulang \"{$recurring->description}\" ({$recurring->frequency})";

    ActivityLogger::created($recurring, $logDescription);

    return response()->json([
      'status' => 'success',
      'message' => "Transaksi berulang \"{$recurring->description}\" berhasil dibuat.",
      'data' => $recurring,
    ], 201);
  }

  /**
   * Detail satu recurring transaction.
   *
   * Menampilkan detail lengkap termasuk relasi wallet asal dan tujuan
   * (to_wallet_id hanya untuk type='transfer').
   */
  public function show(Request $request, string $id): JsonResponse
  {
    $recurring = $this->findFamilyRecurring($request, $id);
    if (!$recurring) {
      return $this->notFoundResponse();
    }

    $recurring->load([
      'wallet:id,name,color,icon',
      'toWallet:id,name,color,icon',
      'user:id,name',
    ]);

    return response()->json([
      'status' => 'success',
      'data' => $recurring,
    ]);
  }

  /**
   * Update recurring transaction.
   *
   * Hanya admin yang bisa mengupdate. Field yang tidak dikirim tidak berubah.
   * Validasi kepemilikan wallet (wallet_id & to_wallet_id) terhadap family user.
   */
  public function update(Request $request, string $id): JsonResponse
  {
    $recurring = $this->findFamilyRecurring($request, $id);
    if (!$recurring) {
      return $this->notFoundResponse();
    }

    $familyId = $request->user()->familyMember->family_id;

    // Validasi manual untuk update (field opsional via 'sometimes').
    $validated = $request->validate([
      'wallet_id' => ['sometimes', 'uuid', 'exists:wallets,id'],
      'to_wallet_id' => ['sometimes', 'nullable', 'uuid', 'exists:wallets,id', 'different:wallet_id'],
      'type' => ['sometimes', 'string', 'in:income,expense,transfer'],
      'amount' => ['sometimes', 'numeric', 'min:0.01', 'max:99999999999.99'],
      'description' => ['sometimes', 'string', 'max:255'],
      'frequency' => ['sometimes', 'string', 'in:daily,weekly,monthly,yearly'],
      'start_date' => ['sometimes', 'date'],
      'end_date' => ['nullable', 'date'],
    ]);

    // Jika wallet_id berubah, pastikan milik keluarga yang sama.
    if (isset($validated['wallet_id'])) {
      $walletBelongsToFamily = Wallet::where('id', $validated['wallet_id'])
        ->where('family_id', $familyId)
        ->exists();
      if (!$walletBelongsToFamily) {
        return response()->json([
          'status' => 'error',
          'message' => 'Dompet tidak ditemukan atau bukan milik keluarga Anda.',
        ], 422);
      }
    }

    // Jika to_wallet_id berubah (dan tidak null), pastikan milik family yang sama.
    if (!empty($validated['to_wallet_id'])) {
      $toWalletOk = Wallet::where('id', $validated['to_wallet_id'])
        ->where('family_id', $familyId)
        ->exists();
      if (!$toWalletOk) {
        return response()->json([
          'status' => 'error',
          'message' => 'Dompet tujuan tidak ditemukan atau bukan milik keluarga Anda.',
        ], 422);
      }
    }

    // Tentukan type final (setelah update) untuk cek konsistensi transfer.
    $finalType = $validated['type'] ?? $recurring->type;
    $finalWalletId = $validated['wallet_id'] ?? $recurring->wallet_id;
    $finalToWalletId = array_key_exists('to_wallet_id', $validated)
      ? $validated['to_wallet_id']
      : $recurring->to_wallet_id;

    if ($finalType === 'transfer') {
      // Transfer wajib punya to_wallet_id dan beda dari wallet_id.
      if (empty($finalToWalletId)) {
        return response()->json([
          'status' => 'error',
          'message' => 'Dompet tujuan wajib diisi untuk tipe transfer.',
          'errors' => ['to_wallet_id' => ['Dompet tujuan wajib diisi.']],
        ], 422);
      }
      if ($finalToWalletId === $finalWalletId) {
        return response()->json([
          'status' => 'error',
          'message' => 'Dompet tujuan tidak boleh sama dengan dompet asal.',
          'errors' => ['to_wallet_id' => ['Dompet tujuan harus beda dari dompet asal.']],
        ], 422);
      }
    } else {
      // Non-transfer: paksa kosongkan to_wallet_id supaya tidak "nyangkut".
      $validated['to_wallet_id'] = null;
    }

    $recurring->update($validated);
    $recurring->load([
      'wallet:id,name,color,icon',
      'toWallet:id,name,color,icon',
      'user:id,name',
    ]);

    ActivityLogger::updated(
      $recurring,
      "{$request->user()->name} mengupdate transaksi berulang \"{$recurring->description}\"",
      $recurring->getChanges()
    );

    return response()->json([
      'status' => 'success',
      'message' => "Transaksi berulang \"{$recurring->description}\" berhasil diupdate.",
      'data' => $recurring,
    ]);
  }

  /**
   * Hapus recurring transaction.
   *
   * Langsung delete permanen (tidak ada soft delete untuk recurring).
   * Transaksi yang sudah ter-generate (di tabel transactions) TIDAK ikut
   * terhapus — itu dianggap catatan historis yang valid.
   */
  public function destroy(Request $request, string $id): JsonResponse
  {
    $recurring = $this->findFamilyRecurring($request, $id);
    if (!$recurring) {
      return $this->notFoundResponse();
    }

    $description = $recurring->description;

    ActivityLogger::deleted(
      $recurring,
      "{$request->user()->name} menghapus transaksi berulang \"{$description}\""
    );

    $recurring->delete();

    return response()->json([
      'status' => 'success',
      'message' => "Transaksi berulang \"{$description}\" berhasil dihapus.",
    ]);
  }

  /**
   * Toggle pause/resume recurring transaction.
   *
   * Jika sedang aktif → pause (is_active = false).
   * Jika sedang pause → resume (is_active = true).
   */
  public function toggle(Request $request, string $id): JsonResponse
  {
    $recurring = $this->findFamilyRecurring($request, $id);
    if (!$recurring) {
      return $this->notFoundResponse();
    }

    $recurring->update(['is_active' => !$recurring->is_active]);
    $recurring->load([
      'wallet:id,name,color,icon',
      'toWallet:id,name,color,icon',
      'user:id,name',
    ]);

    $statusText = $recurring->is_active ? 'diaktifkan' : 'dijeda';

    ActivityLogger::updated(
      $recurring,
      "{$request->user()->name} {$statusText} transaksi berulang \"{$recurring->description}\""
    );

    return response()->json([
      'status' => 'success',
      'message' => "Transaksi berulang \"{$recurring->description}\" berhasil {$statusText}.",
      'data' => $recurring,
    ]);
  }

  /**
   * Eksekusi manual recurring transaction.
   *
   * Membuat transaksi nyata dari template recurring ini, tanpa menunggu
   * scheduler. Untuk type='transfer', membuat PASANGAN transfer_out +
   * transfer_in dengan transfer_group_id baru.
   *
   * ALUR:
   * 1. Jalankan helper executeRecurring() — handle semua tipe + atomic DB.
   * 2. Update next_due_date ke jadwal berikutnya + last_executed_at.
   * 3. Log aktivitas.
   */
  public function execute(Request $request, string $id): JsonResponse
  {
    $recurring = $this->findFamilyRecurring($request, $id);
    if (!$recurring) {
      return $this->notFoundResponse();
    }

    // Cek apakah sudah melewati end_date.
    if ($recurring->end_date && Carbon::today()->gt($recurring->end_date)) {
      return response()->json([
        'status' => 'error',
        'message' => 'Transaksi berulang ini sudah melewati tanggal berakhir.',
      ], 422);
    }

    try {
      $result = self::executeRecurring($recurring, Carbon::today());
    } catch (RuntimeException $e) {
      // Saldo asal kurang saat eksekusi transfer → 422 ke user.
      if ($e->getCode() === self::INSUFFICIENT_BALANCE_CODE) {
        throw new HttpResponseException(response()->json([
          'status' => 'error',
          'message' => $e->getMessage(),
          'errors' => ['amount' => ['Saldo dompet asal tidak mencukupi.']],
        ], 422));
      }
      throw $e; // error lain: biarkan bubble up jadi 500.
    }

    // Update jadwal berikutnya.
    $recurring->update([
      'next_due_date' => self::calculateNextDueDate($recurring),
      'last_executed_at' => now(),
    ]);

    $recurring->load([
      'wallet:id,name,color,icon',
      'toWallet:id,name,color,icon',
      'user:id,name',
    ]);

    // Log aktivitas — beda narasi untuk transfer.
    $userName = $request->user()->name;
    $formattedAmount = number_format($recurring->amount, 0, ',', '.');
    $actDesc = $recurring->type === 'transfer'
      ? "{$userName} mengeksekusi transfer otomatis \"{$recurring->description}\" — Rp {$formattedAmount}"
      : "{$userName} mengeksekusi manual transaksi berulang \"{$recurring->description}\" — Rp {$formattedAmount}";

    // Subject log = transaksi pertama yang ter-generate (supaya ada link ke row).
    ActivityLogger::created($result['transactions'][0], $actDesc);

    return response()->json([
      'status' => 'success',
      'message' => "Transaksi dari \"{$recurring->description}\" berhasil dibuat.",
      'data' => [
        'recurring' => $recurring,
        'transactions' => $result['transactions'],
        'transfer_group_id' => $result['transfer_group_id'] ?? null,
      ],
    ]);
  }

  // ==================== BUSINESS LOGIC (SHARED) ====================

  /**
   * Eksekusi satu recurring transaction — dipanggil baik dari endpoint
   * execute() (manual) maupun command `recurring:process` (scheduler).
   *
   * Return array:
   *   [
   *     'transactions'      => [Transaction, ...],  // 1 row untuk income/expense, 2 row untuk transfer
   *     'transfer_group_id' => string|null,         // UUID pair (null untuk non-transfer)
   *   ]
   *
   * Exception:
   * - RuntimeException(code=INSUFFICIENT_BALANCE_CODE) jika saldo asal tidak
   *   cukup untuk eksekusi transfer. Caller bertanggung jawab menangani
   *   (scheduler: skip+log, controller: 422 response).
   */
  public static function executeRecurring(RecurringTransaction $recurring, Carbon $date): array
  {
    if ($recurring->type === 'transfer') {
      return self::executeTransferRecurring($recurring, $date);
    }

    // income / expense — 1 transaksi tunggal, tidak perlu lock.
    $tx = Transaction::create([
      'family_id' => $recurring->family_id,
      'user_id' => $recurring->user_id,
      'wallet_id' => $recurring->wallet_id,
      'recurring_transaction_id' => $recurring->id,
      'type' => $recurring->type,
      'amount' => $recurring->amount,
      'description' => $recurring->description . ' (otomatis)',
      'transaction_date' => $date,
    ]);

    return [
      'transactions' => [$tx],
      'transfer_group_id' => null,
    ];
  }

  /**
   * Eksekusi recurring transfer — buat pasangan transfer_out + transfer_in
   * secara atomik dengan lock supaya race condition saldo tidak terjadi.
   *
   * Beda dengan TransferController@store: transfer_group_id di-generate baru
   * setiap eksekusi — 1 recurring bisa menghasilkan banyak pair sepanjang
   * waktu (misal: auto-budget bulanan selama 1 tahun = 12 pair).
   */
  private static function executeTransferRecurring(RecurringTransaction $recurring, Carbon $date): array
  {
    $transferGroupId = (string) Str::uuid();
    $amount = (float) $recurring->amount;

    $result = DB::transaction(function () use ($recurring, $date, $transferGroupId, $amount) {
      // Lock kedua wallet dengan urutan ID konsisten (cegah deadlock antar
      // recurring paralel yang saling mengunci terbalik).
      $ids = [$recurring->wallet_id, $recurring->to_wallet_id];
      sort($ids);

      $locked = Wallet::whereIn('id', $ids)
        ->lockForUpdate()
        ->get()
        ->keyBy('id');

      $fromWallet = $locked[$recurring->wallet_id] ?? null;
      if (!$fromWallet) {
        throw new RuntimeException("Dompet asal tidak ditemukan saat eksekusi recurring transfer.");
      }

      $fromBalance = $fromWallet->calculateBalance();
      if ($fromBalance < $amount) {
        throw new RuntimeException(
          sprintf(
            'Saldo dompet "%s" tidak cukup untuk transfer otomatis "%s". Saldo: Rp %s, dibutuhkan: Rp %s.',
            $fromWallet->name,
            $recurring->description,
            number_format($fromBalance, 0, ',', '.'),
            number_format($amount, 0, ',', '.'),
          ),
          self::INSUFFICIENT_BALANCE_CODE
        );
      }

      $outTx = Transaction::create([
        'family_id' => $recurring->family_id,
        'user_id' => $recurring->user_id,
        'wallet_id' => $recurring->wallet_id,
        'recurring_transaction_id' => $recurring->id,
        'transfer_group_id' => $transferGroupId,
        'type' => 'transfer_out',
        'amount' => $amount,
        'description' => $recurring->description . ' (otomatis)',
        'transaction_date' => $date,
      ]);

      $inTx = Transaction::create([
        'family_id' => $recurring->family_id,
        'user_id' => $recurring->user_id,
        'wallet_id' => $recurring->to_wallet_id,
        'recurring_transaction_id' => $recurring->id,
        'transfer_group_id' => $transferGroupId,
        'type' => 'transfer_in',
        'amount' => $amount,
        'description' => $recurring->description . ' (otomatis)',
        'transaction_date' => $date,
      ]);

      return [$outTx, $inTx];
    });

    return [
      'transactions' => $result,
      'transfer_group_id' => $transferGroupId,
    ];
  }

  // ==================== HELPER METHODS ====================

  /**
   * Cari recurring transaction milik keluarga user.
   * Return null jika tidak ditemukan.
   */
  private function findFamilyRecurring(Request $request, string $id): ?RecurringTransaction
  {
    $familyId = $request->user()->familyMember->family_id;

    return RecurringTransaction::where('id', $id)
      ->where('family_id', $familyId)
      ->first();
  }

  /**
   * Hitung tanggal due date berikutnya berdasarkan frekuensi.
   *
   * LOGIKA:
   * - daily   : tambah 1 hari
   * - weekly  : tambah 1 minggu
   * - monthly : tambah 1 bulan
   * - yearly  : tambah 1 tahun
   *
   * Menggunakan Carbon untuk handle edge case (misal: 31 Januari + 1 bulan = 28/29 Februari).
   */
  public static function calculateNextDueDate(RecurringTransaction $recurring): Carbon
  {
    $current = $recurring->next_due_date instanceof Carbon
      ? $recurring->next_due_date->copy()
      : Carbon::parse($recurring->next_due_date);

    return match ($recurring->frequency) {
      'daily' => $current->addDay(),
      'weekly' => $current->addWeek(),
      'monthly' => $current->addMonth(),
      'yearly' => $current->addYear(),
    };
  }

  /**
   * Response 404 standar.
   */
  private function notFoundResponse(): JsonResponse
  {
    return response()->json([
      'status' => 'error',
      'message' => 'Transaksi berulang tidak ditemukan.',
    ], 404);
  }
}
