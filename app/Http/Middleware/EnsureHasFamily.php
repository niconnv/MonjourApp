<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ==========================================================================
 * Middleware: EnsureHasFamily — Pastikan User Punya Keluarga
 * ==========================================================================
 *
 * Middleware ini memastikan user yang sedang login sudah bergabung
 * dengan sebuah keluarga (family) sebelum bisa mengakses endpoint tertentu.
 *
 * KENAPA PERLU?
 * Hampir semua fitur MonjourApp (wallet, transaksi, laporan, dll)
 * berhubungan dengan keluarga. User yang belum punya keluarga
 * tidak bisa mengakses fitur-fitur tersebut.
 *
 * CARA PAKAI DI ROUTE:
 * Route::middleware(['auth:api', 'has-family'])->group(function () {
 *     // Endpoint yang butuh family
 * });
 *
 * ALUR:
 * 1. Cek apakah user punya record di tabel family_members
 * 2. Jika ya → lanjut ke controller (next)
 * 3. Jika tidak → return 403 (Forbidden)
 */
class EnsureHasFamily
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Cek apakah user punya keanggotaan keluarga
        if (!$user || !$user->familyMember) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamu belum bergabung dengan keluarga manapun. Buat keluarga baru atau join dengan kode invite.',
            ], 403);
        }

        return $next($request);
    }
}
