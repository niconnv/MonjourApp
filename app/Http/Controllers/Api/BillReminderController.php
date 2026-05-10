<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreBillReminderRequest;
use App\Models\BillReminder;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ==========================================================================
 * BillReminderController — Kelola Pengingat Tagihan
 * ==========================================================================
 *
 * CRUD + toggle untuk pengingat tagihan bulanan.
 *
 * PERBEDAAN DENGAN RECURRING TRANSACTION:
 * - Recurring = auto-buat transaksi (jumlah tetap, misal: gaji, cicilan)
 * - Bill Reminder = hanya kirim NOTIFIKASI (jumlah bisa beda, misal: listrik, air)
 *
 * CONTOH:
 * - "Listrik PLN"   → due_day: 20, remind: 3 hari sebelum → notifikasi tanggal 17
 * - "Wifi Indihome"  → due_day: 5, remind: 2 hari sebelum → notifikasi tanggal 3
 *
 * ROLE AKSES:
 * - Semua anggota bisa melihat (index, show)
 * - Hanya admin yang bisa CRUD dan toggle
 *
 * @tags Bill Reminders
 */
class BillReminderController extends Controller
{
  /**
   * List semua bill reminder keluarga.
   *
   * Filter query parameters:
   * - is_active: 1|0
   * - wallet_id: UUID wallet tertentu
   * - sort: name|due_day|amount|created_at (default: due_day)
   * - order: asc|desc (default: asc)
   */
  public function index(Request $request): JsonResponse
  {
    $familyId = $request->user()->familyMember->family_id;

    $query = BillReminder::where('family_id', $familyId)
      ->with('wallet:id,name,color,icon');

    // Filter: status aktif
    if ($request->filled('is_active')) {
      $query->where('is_active', (bool) $request->is_active);
    }

    // Filter: wallet tertentu
    if ($request->filled('wallet_id')) {
      $query->where('wallet_id', $request->wallet_id);
    }

    // Sorting
    $sort = $request->input('sort', 'due_day');
    $order = $request->input('order', 'asc');
    $allowedSorts = ['name', 'due_day', 'amount', 'created_at'];
    if (!in_array($sort, $allowedSorts)) $sort = 'due_day';

    $query->orderBy($sort, $order);

    $reminders = $query->get();

    return response()->json([
      'status' => 'success',
      'data' => $reminders,
    ]);
  }

  /**
   * Buat bill reminder baru.
   *
   * Hanya admin yang bisa membuat. Default remind_days_before = 3
   * jika tidak dikirim.
   */
  public function store(StoreBillReminderRequest $request): JsonResponse
  {
    $familyId = $request->user()->familyMember->family_id;

    $reminder = BillReminder::create([
      'family_id' => $familyId,
      ...$request->validated(),
      'remind_days_before' => $request->remind_days_before ?? 3,
      'is_active' => true,
    ]);

    $reminder->load('wallet:id,name,color,icon');

    ActivityLogger::created(
      $reminder,
      "{$request->user()->name} membuat pengingat tagihan \"{$reminder->name}\" (jatuh tempo tanggal {$reminder->due_day})"
    );

    return response()->json([
      'status' => 'success',
      'message' => "Pengingat tagihan \"{$reminder->name}\" berhasil dibuat.",
      'data' => $reminder,
    ], 201);
  }

  /**
   * Detail satu bill reminder.
   */
  public function show(Request $request, string $id): JsonResponse
  {
    $reminder = $this->findFamilyReminder($request, $id);
    if (!$reminder) {
      return $this->notFoundResponse();
    }

    $reminder->load('wallet:id,name,color,icon');

    return response()->json([
      'status' => 'success',
      'data' => $reminder,
    ]);
  }

  /**
   * Update bill reminder.
   *
   * Hanya admin yang bisa mengupdate. Field yang tidak dikirim tidak berubah.
   */
  public function update(Request $request, string $id): JsonResponse
  {
    $reminder = $this->findFamilyReminder($request, $id);
    if (!$reminder) {
      return $this->notFoundResponse();
    }

    $familyId = $request->user()->familyMember->family_id;

    $validated = $request->validate([
      'wallet_id' => ['nullable', 'uuid', 'exists:wallets,id'],
      'name' => ['sometimes', 'string', 'max:255'],
      'amount' => ['nullable', 'numeric', 'min:0', 'max:99999999999.99'],
      'due_day' => ['sometimes', 'integer', 'min:1', 'max:31'],
      'remind_days_before' => ['sometimes', 'integer', 'min:1', 'max:30'],
    ]);

    // Jika wallet_id dikirim, pastikan milik keluarga yang sama
    if (isset($validated['wallet_id']) && $validated['wallet_id'] !== null) {
      $walletBelongsToFamily = \App\Models\Wallet::where('id', $validated['wallet_id'])
        ->where('family_id', $familyId)
        ->exists();
      if (!$walletBelongsToFamily) {
        return response()->json([
          'status' => 'error',
          'message' => 'Dompet tidak ditemukan atau bukan milik keluarga Anda.',
        ], 422);
      }
    }

    $reminder->update($validated);
    $reminder->load('wallet:id,name,color,icon');

    ActivityLogger::updated(
      $reminder,
      "{$request->user()->name} mengupdate pengingat tagihan \"{$reminder->name}\"",
      $reminder->getChanges()
    );

    return response()->json([
      'status' => 'success',
      'message' => "Pengingat tagihan \"{$reminder->name}\" berhasil diupdate.",
      'data' => $reminder,
    ]);
  }

  /**
   * Hapus bill reminder.
   *
   * Langsung delete permanen (tidak ada soft delete untuk bill reminder).
   */
  public function destroy(Request $request, string $id): JsonResponse
  {
    $reminder = $this->findFamilyReminder($request, $id);
    if (!$reminder) {
      return $this->notFoundResponse();
    }

    $name = $reminder->name;

    ActivityLogger::deleted(
      $reminder,
      "{$request->user()->name} menghapus pengingat tagihan \"{$name}\""
    );

    $reminder->delete();

    return response()->json([
      'status' => 'success',
      'message' => "Pengingat tagihan \"{$name}\" berhasil dihapus.",
    ]);
  }

  /**
   * Toggle aktif/nonaktif bill reminder.
   *
   * Jika aktif → nonaktifkan (tidak kirim notifikasi).
   * Jika nonaktif → aktifkan kembali.
   */
  public function toggle(Request $request, string $id): JsonResponse
  {
    $reminder = $this->findFamilyReminder($request, $id);
    if (!$reminder) {
      return $this->notFoundResponse();
    }

    $reminder->update(['is_active' => !$reminder->is_active]);
    $reminder->load('wallet:id,name,color,icon');

    $statusText = $reminder->is_active ? 'diaktifkan' : 'dinonaktifkan';

    ActivityLogger::updated(
      $reminder,
      "{$request->user()->name} {$statusText} pengingat tagihan \"{$reminder->name}\""
    );

    return response()->json([
      'status' => 'success',
      'message' => "Pengingat tagihan \"{$reminder->name}\" berhasil {$statusText}.",
      'data' => $reminder,
    ]);
  }

    // ==================== HELPER METHODS ====================

  /**
   * Cari bill reminder milik keluarga user.
   */
  private function findFamilyReminder(Request $request, string $id): ?BillReminder
  {
    $familyId = $request->user()->familyMember->family_id;

    return BillReminder::where('id', $id)
      ->where('family_id', $familyId)
      ->first();
  }

  /**
   * Response 404 standar.
   */
  private function notFoundResponse(): JsonResponse
  {
    return response()->json([
      'status' => 'error',
      'message' => 'Pengingat tagihan tidak ditemukan.',
    ], 404);
  }
}
