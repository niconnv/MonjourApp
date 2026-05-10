<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ==========================================================================
 * ActivityLogController — Riwayat Aktivitas Keluarga
 * ==========================================================================
 *
 * Menampilkan riwayat aktivitas keluarga secara kronologis.
 * Data ditulis oleh ActivityLogger service di controller lain.
 *
 * FITUR:
 * - Paginated list
 * - Filter by action (created/updated/deleted/restored)
 * - Filter by member (user_id)
 * - Search by description
 *
 * @tags Activity Log
 */
class ActivityLogController extends Controller
{
  /**
   * Daftar riwayat aktivitas keluarga (paginated).
   *
   * Query params:
   * - action    : created|updated|deleted|restored
   * - user_id   : UUID (filter by member)
   * - search    : keyword di description
   * - date_from : YYYY-MM-DD (filter mulai tanggal)
   * - date_to   : YYYY-MM-DD (filter sampai tanggal)
   * - per_page  : jumlah per halaman (default 20)
   */
  public function index(Request $request): JsonResponse
  {
    $user = $request->user();
    $familyId = $user->familyMember->family_id;

    $query = ActivityLog::where('family_id', $familyId)
      ->with('user:id,name,avatar')
      ->orderByDesc('created_at');

    // Filter by action
    if ($request->filled('action')) {
      $query->where('action', $request->action);
    }

    // Filter by member
    if ($request->filled('user_id')) {
      $query->where('user_id', $request->user_id);
    }

    // Search by description
    if ($request->filled('search')) {
      $query->where('description', 'like', '%' . $request->search . '%');
    }

    // Filter by date range
    if ($request->filled('date_from')) {
      $query->whereDate('created_at', '>=', $request->date_from);
    }
    if ($request->filled('date_to')) {
      $query->whereDate('created_at', '<=', $request->date_to);
    }

    $perPage = (int) $request->input('per_page', 20);
    $logs = $query->paginate($perPage);

    return response()->json([
      'status' => 'success',
      'data' => $logs->items(),
      'meta' => [
        'current_page' => $logs->currentPage(),
        'per_page' => $logs->perPage(),
        'total' => $logs->total(),
        'last_page' => $logs->lastPage(),
      ],
    ]);
  }
}
