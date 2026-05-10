<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FamilyMember;
use App\Models\RoleRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * ==========================================================================
 * RoleRequestController — Pengajuan Jadi Kepala Keluarga
 * ==========================================================================
 *
 * Controller untuk mengelola pengajuan perubahan role.
 * Saat ini fokus pada pengajuan menjadi admin (kepala keluarga).
 *
 * ALUR:
 * 1. Member kirim pengajuan (store) → status 'pending'
 * 2. Admin lihat daftar pengajuan (index) → review
 * 3. Admin approve → pemohon jadi admin, admin lama jadi member
 *    Admin reject  → pengajuan ditolak, role tetap
 *
 * ATURAN BISNIS:
 * - Hanya member/viewer yang bisa mengajukan (admin sudah punya akses penuh)
 * - Satu user hanya bisa punya 1 pengajuan pending
 * - Jika di-approve, terjadi "swap": pemohon naik jadi admin, admin turun jadi member
 * - Pengajuan yang sudah diproses tidak bisa diubah lagi
 *
 * AKSES:
 * - store     : member/viewer (yang mengajukan)
 * - index     : admin (melihat semua pengajuan)
 * - approve   : admin
 * - reject    : admin
 * - myRequest : member/viewer (melihat status pengajuan sendiri)
 * - cancel    : member/viewer (batalkan pengajuan pending)
 *
 * @tags Role Requests
 */
class RoleRequestController extends Controller
{
    /**
     * Kirim pengajuan jadi kepala keluarga.
     *
     * Member atau viewer bisa mengajukan diri menjadi admin.
     * Hanya boleh ada 1 pengajuan pending per user per keluarga.
     *
     * POST /api/v1/family/role-requests
     * Body: { reason? }
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ], [
            'reason.max' => 'Alasan maksimal 500 karakter.',
        ]);

        $user = $request->user();
        $member = $user->familyMember;

        // Admin tidak perlu mengajukan — sudah jadi kepala keluarga
        if ($member->role === 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamu sudah menjadi kepala keluarga (admin).',
            ], 422);
        }

        // Cek apakah sudah ada pengajuan pending
        $existing = RoleRequest::where('requester_id', $user->id)
            ->where('family_id', $member->family_id)
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamu sudah memiliki pengajuan yang sedang menunggu persetujuan.',
            ], 422);
        }

        // Buat pengajuan baru
        $roleRequest = RoleRequest::create([
            'requester_id' => $user->id,
            'family_id' => $member->family_id,
            'requested_role' => 'admin',
            'reason' => $request->reason,
            'status' => 'pending',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Pengajuan berhasil dikirim. Menunggu persetujuan kepala keluarga.',
            'data' => $this->formatRoleRequest($roleRequest),
        ], 201);
    }

    /**
     * Daftar semua pengajuan di keluarga (Admin only).
     *
     * Menampilkan pengajuan pending terlebih dahulu, lalu yang sudah diproses.
     * Admin menggunakan endpoint ini untuk melihat siapa saja yang mengajukan.
     *
     * GET /api/v1/family/role-requests
     * Query: status=pending|approved|rejected (opsional, filter)
     */
    public function index(Request $request): JsonResponse
    {
        $familyId = $request->user()->familyMember->family_id;

        $query = RoleRequest::where('family_id', $familyId)
            ->with(['requester:id,name,email', 'processor:id,name']);

        // Filter status (opsional)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Urutkan: pending dulu, lalu terbaru
        $requests = $query
            ->orderByRaw("FIELD(status, 'pending', 'rejected', 'approved')")
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($r) => $this->formatRoleRequest($r));

        return response()->json([
            'status' => 'success',
            'data' => $requests,
        ]);
    }

    /**
     * Lihat status pengajuan sendiri.
     *
     * Member/viewer bisa melihat pengajuan yang pernah mereka kirim.
     * Berguna untuk mengecek apakah pengajuan sudah diproses.
     *
     * GET /api/v1/family/role-requests/my
     */
    public function myRequest(Request $request): JsonResponse
    {
        $user = $request->user();
        $familyId = $user->familyMember->family_id;

        $requests = RoleRequest::where('requester_id', $user->id)
            ->where('family_id', $familyId)
            ->with('processor:id,name')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($r) => $this->formatRoleRequest($r));

        return response()->json([
            'status' => 'success',
            'data' => $requests,
        ]);
    }

    /**
     * Batalkan pengajuan yang masih pending.
     *
     * User hanya bisa membatalkan pengajuan milik sendiri yang statusnya pending.
     *
     * DELETE /api/v1/family/role-requests/{id}
     */
    public function cancel(Request $request, string $id): JsonResponse
    {
        $user = $request->user();

        $roleRequest = RoleRequest::where('id', $id)
            ->where('requester_id', $user->id)
            ->where('status', 'pending')
            ->first();

        if (!$roleRequest) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pengajuan tidak ditemukan atau sudah diproses.',
            ], 404);
        }

        $roleRequest->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Pengajuan berhasil dibatalkan.',
        ]);
    }

    /**
     * Setujui pengajuan (Admin only).
     *
     * Jika disetujui, terjadi "role swap":
     * - Pemohon naik menjadi admin (kepala keluarga baru)
     * - Admin yang menyetujui turun menjadi member
     *
     * Menggunakan DB::transaction agar perubahan role atomic
     * (semua berhasil atau semua gagal, tidak setengah-setengah).
     *
     * POST /api/v1/family/role-requests/{id}/approve
     * Body: { admin_note? }
     */
    public function approve(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $admin = $request->user();
        $familyId = $admin->familyMember->family_id;

        $roleRequest = RoleRequest::where('id', $id)
            ->where('family_id', $familyId)
            ->where('status', 'pending')
            ->first();

        if (!$roleRequest) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pengajuan tidak ditemukan atau sudah diproses.',
            ], 404);
        }

        // Gunakan transaction agar role swap atomic
        DB::transaction(function () use ($roleRequest, $admin, $request) {
            // 1. Update status pengajuan → approved
            $roleRequest->update([
                'status' => 'approved',
                'processed_by' => $admin->id,
                'admin_note' => $request->admin_note,
                'processed_at' => now(),
            ]);

            // 2. Pemohon naik jadi admin
            FamilyMember::where('user_id', $roleRequest->requester_id)
                ->where('family_id', $roleRequest->family_id)
                ->update(['role' => 'admin']);

            // 3. Admin lama turun jadi member
            FamilyMember::where('user_id', $admin->id)
                ->where('family_id', $roleRequest->family_id)
                ->update(['role' => 'member']);
        });

        // Ambil data terbaru untuk response
        $roleRequest->load('requester:id,name,email');

        return response()->json([
            'status' => 'success',
            'message' => "\"{$roleRequest->requester->name}\" sekarang menjadi kepala keluarga. Kamu menjadi member.",
            'data' => $this->formatRoleRequest($roleRequest->fresh()),
        ]);
    }

    /**
     * Tolak pengajuan (Admin only).
     *
     * Pengajuan ditandai sebagai rejected. Tidak ada perubahan role.
     * Admin bisa memberikan catatan alasan penolakan.
     *
     * POST /api/v1/family/role-requests/{id}/reject
     * Body: { admin_note? }
     */
    public function reject(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $admin = $request->user();
        $familyId = $admin->familyMember->family_id;

        $roleRequest = RoleRequest::where('id', $id)
            ->where('family_id', $familyId)
            ->where('status', 'pending')
            ->first();

        if (!$roleRequest) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pengajuan tidak ditemukan atau sudah diproses.',
            ], 404);
        }

        $roleRequest->update([
            'status' => 'rejected',
            'processed_by' => $admin->id,
            'admin_note' => $request->admin_note,
            'processed_at' => now(),
        ]);

        $roleRequest->load('requester:id,name,email');

        return response()->json([
            'status' => 'success',
            'message' => "Pengajuan dari \"{$roleRequest->requester->name}\" ditolak.",
            'data' => $this->formatRoleRequest($roleRequest->fresh()),
        ]);
    }

    // ==================== HELPER METHODS ====================

    /**
     * Format data role request untuk response API.
     */
    private function formatRoleRequest(RoleRequest $r): array
    {
        return [
            'id' => $r->id,
            'requester' => $r->requester ? [
                'id' => $r->requester->id,
                'name' => $r->requester->name,
                'email' => $r->requester->email,
            ] : null,
            'requested_role' => $r->requested_role,
            'reason' => $r->reason,
            'status' => $r->status,
            'processed_by' => $r->processor ? [
                'id' => $r->processor->id,
                'name' => $r->processor->name,
            ] : null,
            'admin_note' => $r->admin_note,
            'processed_at' => $r->processed_at,
            'created_at' => $r->created_at,
        ];
    }
}
