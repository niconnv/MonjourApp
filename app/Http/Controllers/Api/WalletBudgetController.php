<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Models\WalletBudget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ==========================================================================
 * WalletBudgetController — Budget Override Per Bulan
 * ==========================================================================
 *
 * Controller untuk mengelola budget override wallet per bulan.
 *
 * KONSEP:
 * Setiap wallet punya default_budget (budget tetap per bulan).
 * Tapi kadang ada bulan tertentu yang butuh budget berbeda.
 * Contoh: Wallet "Makan" default Rp 2jt, tapi Desember jadi Rp 3.5jt.
 *
 * Record di tabel wallet_budgets meng-override default_budget untuk bulan itu.
 * Jika tidak ada record, sistem pakai default_budget dari wallet.
 *
 * AKSES:
 * - Semua anggota bisa melihat (index)
 * - Hanya admin yang bisa set/reset budget (upsert, destroy)
 *
 * @tags Wallet Budgets
 */
class WalletBudgetController extends Controller
{
    /**
     * List budget per bulan untuk wallet tertentu.
     *
     * Menampilkan semua budget override yang pernah diset.
     * Diurutkan dari yang terbaru.
     */
    public function index(Request $request, string $walletId): JsonResponse
    {
        $wallet = $this->findFamilyWallet($request, $walletId);
        if (!$wallet) {
            return $this->notFoundResponse('Dompet tidak ditemukan.');
        }

        $budgets = $wallet->budgets()
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'month' => $b->month,
                'year' => $b->year,
                'amount' => (float) $b->amount,
                // Info tambahan: label bulan untuk ditampilkan di UI
                'label' => $this->monthLabel($b->month, $b->year),
            ]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'wallet_id' => $wallet->id,
                'wallet_name' => $wallet->name,
                'default_budget' => (float) $wallet->default_budget,
                'budgets' => $budgets,
            ],
        ]);
    }

    /**
     * Set atau update budget untuk bulan tertentu.
     *
     * Menggunakan "upsert" pattern: jika sudah ada record untuk bulan itu,
     * update amount-nya. Jika belum ada, buat baru.
     *
     * @param string $walletId — ID wallet
     * @param int $year — Tahun (contoh: 2026)
     * @param int $month — Bulan (1-12)
     */
    public function upsert(Request $request, string $walletId, int $year, int $month): JsonResponse
    {
        // Validasi input
        $request->validate([
            'amount' => ['required', 'numeric', 'min:0', 'max:99999999999.99'],
        ], [
            'amount.required' => 'Jumlah budget wajib diisi.',
            'amount.numeric' => 'Budget harus berupa angka.',
            'amount.min' => 'Budget tidak boleh negatif.',
        ]);

        // Validasi bulan
        if ($month < 1 || $month > 12) {
            return response()->json([
                'status' => 'error',
                'message' => 'Bulan harus antara 1-12.',
            ], 422);
        }

        $wallet = $this->findFamilyWallet($request, $walletId);
        if (!$wallet) {
            return $this->notFoundResponse('Dompet tidak ditemukan.');
        }

        // Upsert: update jika ada, create jika belum
        $budget = WalletBudget::updateOrCreate(
            [
                'wallet_id' => $wallet->id,
                'month' => $month,
                'year' => $year,
            ],
            [
                'amount' => $request->amount,
            ]
        );

        $label = $this->monthLabel($month, $year);

        return response()->json([
            'status' => 'success',
            'message' => "Budget {$label} untuk \"{$wallet->name}\" berhasil diatur: Rp " . number_format($request->amount, 0, ',', '.'),
            'data' => [
                'id' => $budget->id,
                'wallet_id' => $wallet->id,
                'month' => $month,
                'year' => $year,
                'amount' => (float) $budget->amount,
            ],
        ]);
    }

    /**
     * Reset budget bulan tertentu ke default.
     *
     * Menghapus record budget override, sehingga bulan itu
     * kembali menggunakan default_budget dari wallet.
     */
    public function destroy(Request $request, string $walletId, int $year, int $month): JsonResponse
    {
        $wallet = $this->findFamilyWallet($request, $walletId);
        if (!$wallet) {
            return $this->notFoundResponse('Dompet tidak ditemukan.');
        }

        $deleted = WalletBudget::where('wallet_id', $wallet->id)
            ->where('month', $month)
            ->where('year', $year)
            ->delete();

        if (!$deleted) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak ada budget override untuk bulan ini.',
            ], 404);
        }

        $label = $this->monthLabel($month, $year);

        return response()->json([
            'status' => 'success',
            'message' => "Budget {$label} untuk \"{$wallet->name}\" di-reset ke default: Rp " . number_format($wallet->default_budget, 0, ',', '.'),
        ]);
    }

    // ==================== HELPER METHODS ====================

    /**
     * Cari wallet milik keluarga user.
     */
    private function findFamilyWallet(Request $request, string $id): ?Wallet
    {
        $familyId = $request->user()->familyMember->family_id;

        return Wallet::where('family_id', $familyId)
            ->where('id', $id)
            ->first();
    }

    /**
     * Format label bulan + tahun (contoh: "Januari 2026").
     */
    private function monthLabel(int $month, int $year): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret',
            4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September',
            10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return ($months[$month] ?? $month) . " {$year}";
    }

    /**
     * Response 404 standar.
     */
    private function notFoundResponse(string $message = 'Tidak ditemukan.'): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], 404);
    }
}
