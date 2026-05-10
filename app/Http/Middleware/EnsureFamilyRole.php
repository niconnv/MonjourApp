<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ==========================================================================
 * Middleware: EnsureFamilyRole — Cek Role User di Keluarga
 * ==========================================================================
 *
 * Middleware ini memastikan user memiliki role yang sesuai
 * di keluarganya sebelum bisa mengakses endpoint tertentu.
 *
 * ROLE HIERARCHY:
 * - admin   : Full akses (CRUD wallet, budget, invite/remove member, settings)
 * - member  : Catat transaksi, lihat laporan, edit transaksi sendiri
 * - viewer  : Read-only (hanya lihat dashboard & laporan)
 *
 * CARA PAKAI DI ROUTE:
 * // Hanya admin yang bisa akses
 * Route::middleware(['auth:api', 'has-family', 'family-role:admin']);
 *
 * // Admin ATAU member bisa akses
 * Route::middleware(['auth:api', 'has-family', 'family-role:admin,member']);
 *
 * ALUR:
 * 1. Ambil role user dari tabel family_members
 * 2. Cek apakah role termasuk dalam daftar yang diizinkan
 * 3. Jika ya → lanjut ke controller
 * 4. Jika tidak → return 403 (Forbidden)
 */
class EnsureFamilyRole
{
    /**
     * @param string $roles — Daftar role yang diizinkan, dipisah koma
     *                         Contoh: "admin" atau "admin,member"
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $familyMember = $user?->familyMember;

        // Jika user belum punya family, tolak akses
        if (!$familyMember) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamu belum bergabung dengan keluarga manapun.',
            ], 403);
        }

        // Cek apakah role user termasuk dalam daftar yang diizinkan
        // Contoh: roles = ['admin', 'member'], familyMember->role = 'member' → OK
        if (!in_array($familyMember->role, $roles)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamu tidak memiliki akses untuk melakukan aksi ini. Role kamu: ' . $familyMember->role,
            ], 403);
        }

        return $next($request);
    }
}
