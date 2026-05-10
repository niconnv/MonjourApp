<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreWalletRequest;
use App\Http\Requests\Api\UpdateWalletRequest;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * ==========================================================================
 * WalletController — Kelola Dompet/Kantong Keluarga
 * ==========================================================================
 *
 * Controller untuk CRUD wallet (kantong keuangan keluarga).
 * Setiap keluarga bisa punya banyak wallet untuk mengatur budget.
 *
 * CONTOH WALLET:
 * - "Makan" (regular, budget Rp 2jt/bulan)
 * - "Transport" (regular, budget Rp 1jt/bulan)
 * - "Dana Darurat" (savings, target Rp 50jt)
 *
 * AKSES:
 * - Semua anggota bisa melihat (index, show)
 * - Hanya admin yang bisa CRUD (store, update, destroy, restore, forceDelete)
 * - Semua anggota bisa toggle pin (pin wallet favorit)
 *
 * SOFT DELETE:
 * Wallet yang dihapus masuk "trash" — tidak benar-benar hilang.
 * Admin bisa me-restore atau menghapus permanen.
 * Gunakan query parameter ?trashed=only untuk melihat trash,
 * atau ?trashed=with untuk melihat semua termasuk yang di-trash.
 *
 * @tags Wallets
 */
class WalletController extends Controller
{
    /**
     * List semua wallet keluarga.
     *
     * Menampilkan daftar wallet milik keluarga user yang sedang login.
     * Mendukung filter dan sorting.
     *
     * Filter query parameters:
     * - type: regular|savings
     * - is_pinned: 1|0
     * - is_active: 1|0
     * - trashed: only|with (untuk melihat wallet yang di-soft-delete)
     * - sort: name|created_at|default_budget (default: created_at)
     * - order: asc|desc (default: desc)
     */
    public function index(Request $request): JsonResponse
    {
        $familyId = $request->user()->familyMember->family_id;

        // Mulai query dari wallet milik keluarga ini
        $query = Wallet::where('family_id', $familyId);

        // Filter: trashed (soft-deleted wallets)
        if ($request->trashed === 'only') {
            $query->onlyTrashed();
        } elseif ($request->trashed === 'with') {
            $query->withTrashed();
        }

        // Filter: tipe wallet
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter: pinned
        if ($request->filled('is_pinned')) {
            $query->where('is_pinned', (bool) $request->is_pinned);
        }

        // Filter: active
        if ($request->filled('is_active')) {
            $query->where('is_active', (bool) $request->is_active);
        }

        // Sorting: default by pinned first, then created_at desc
        $sort = $request->input('sort', 'created_at');
        $order = $request->input('order', 'desc');
        $allowedSorts = ['name', 'created_at', 'default_budget', 'type'];
        if (!in_array($sort, $allowedSorts)) $sort = 'created_at';

        $query->orderByDesc('is_pinned')->orderBy($sort, $order);

        // Ambil data dengan budget bulan ini (jika ada override)
        $wallets = $query->get()->map(function ($wallet) {
            return $this->formatWallet($wallet);
        });

        return response()->json([
            'status' => 'success',
            'data' => $wallets,
        ]);
    }

    /**
     * Buat wallet baru.
     *
     * Hanya admin keluarga yang bisa membuat wallet baru.
     * Wallet langsung aktif dan siap digunakan setelah dibuat.
     */
    public function store(StoreWalletRequest $request): JsonResponse
    {
        $familyId = $request->user()->familyMember->family_id;

        $wallet = Wallet::create([
            'family_id' => $familyId,
            ...$request->validated(),
            'alert_threshold' => $request->alert_threshold ?? 80,
            'is_pinned' => false,
            'is_active' => true,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Dompet \"{$wallet->name}\" berhasil dibuat.",
            'data' => $this->formatWallet($wallet),
        ], 201);
    }

    /**
     * Detail wallet.
     *
     * Menampilkan detail satu wallet beserta ringkasan budget bulan ini.
     * Hanya wallet milik keluarga user yang bisa diakses.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $wallet = $this->findFamilyWallet($request, $id);
        if (!$wallet) {
            return $this->notFoundResponse();
        }

        return response()->json([
            'status' => 'success',
            'data' => $this->formatWallet($wallet),
        ]);
    }

    /**
     * Update wallet.
     *
     * Hanya admin yang bisa mengupdate wallet.
     * Field yang tidak dikirim tidak akan berubah.
     */
    public function update(UpdateWalletRequest $request, string $id): JsonResponse
    {
        $wallet = $this->findFamilyWallet($request, $id);
        if (!$wallet) {
            return $this->notFoundResponse();
        }

        $wallet->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => "Dompet \"{$wallet->name}\" berhasil diperbarui.",
            'data' => $this->formatWallet($wallet->fresh()),
        ]);
    }

    /**
     * Soft delete wallet.
     *
     * Wallet dipindahkan ke trash (tidak benar-benar dihapus).
     * Bisa di-restore oleh admin dalam 30 hari.
     * Setelah 30 hari, bisa dihapus permanen.
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $wallet = $this->findFamilyWallet($request, $id);
        if (!$wallet) {
            return $this->notFoundResponse();
        }

        $walletName = $wallet->name;
        $wallet->delete(); // Soft delete — kolom deleted_at diisi timestamp

        return response()->json([
            'status' => 'success',
            'message' => "Dompet \"{$walletName}\" dipindahkan ke trash.",
        ]);
    }

    /**
     * Restore wallet dari trash.
     *
     * Mengembalikan wallet yang sudah di-soft-delete.
     * Hanya admin yang bisa me-restore.
     */
    public function restore(Request $request, string $id): JsonResponse
    {
        $familyId = $request->user()->familyMember->family_id;

        $wallet = Wallet::onlyTrashed()
            ->where('family_id', $familyId)
            ->where('id', $id)
            ->first();

        if (!$wallet) {
            return $this->notFoundResponse('Dompet tidak ditemukan di trash.');
        }

        $wallet->restore();

        return response()->json([
            'status' => 'success',
            'message' => "Dompet \"{$wallet->name}\" berhasil di-restore.",
            'data' => $this->formatWallet($wallet),
        ]);
    }

    /**
     * Hapus wallet permanen.
     *
     * Menghapus wallet secara permanen dari database.
     * PERINGATAN: Aksi ini TIDAK bisa dibatalkan.
     * Hanya admin yang bisa melakukan ini.
     */
    public function forceDelete(Request $request, string $id): JsonResponse
    {
        $familyId = $request->user()->familyMember->family_id;

        $wallet = Wallet::withTrashed()
            ->where('family_id', $familyId)
            ->where('id', $id)
            ->first();

        if (!$wallet) {
            return $this->notFoundResponse();
        }

        $walletName = $wallet->name;

        // Hapus juga budget override terkait
        $wallet->budgets()->delete();
        $wallet->forceDelete();

        return response()->json([
            'status' => 'success',
            'message' => "Dompet \"{$walletName}\" dihapus permanen.",
        ]);
    }

    /**
     * Toggle pin/unpin wallet.
     *
     * Wallet yang di-pin akan tampil di posisi teratas.
     * Semua anggota bisa toggle pin (bukan hanya admin).
     */
    public function togglePin(Request $request, string $id): JsonResponse
    {
        $wallet = $this->findFamilyWallet($request, $id);
        if (!$wallet) {
            return $this->notFoundResponse();
        }

        $wallet->update(['is_pinned' => !$wallet->is_pinned]);
        $action = $wallet->is_pinned ? 'di-pin' : 'di-unpin';

        return response()->json([
            'status' => 'success',
            'message' => "Dompet \"{$wallet->name}\" berhasil {$action}.",
            'data' => ['is_pinned' => $wallet->is_pinned],
        ]);
    }

    /**
     * Histori saldo wallet (untuk line chart di UI).
     *
     * Return deret waktu `[{ date, balance, delta }, ...]` berisi saldo
     * wallet pada akhir tiap titik (harian/mingguan/bulanan), berguna
     * untuk chart "evolusi saldo" dan melihat apakah wallet tabungan
     * sedang bertambah atau tergerus.
     *
     * Query params:
     * - period: '7d' | '30d' | '90d' | '1y' | 'all' (default '30d')
     * - granularity: 'daily' | 'weekly' | 'monthly' (auto kalau tidak diisi)
     *
     * Algoritma:
     * 1. Tentukan tanggal mulai & granularity.
     * 2. Hitung `saldo awal periode` = initial_balance + semua transaksi
     *    sebelum startDate (saldo pada 1 detik sebelum periode dimulai).
     * 3. Query transaksi dalam periode, group per bucket (date/week/month),
     *    agregasi delta (income + transfer_in - expense - transfer_out).
     * 4. Running total: saldo[i] = saldo[i-1] + delta[i].
     *    (Titik pertama pakai `saldo awal periode` sebagai baseline.)
     *
     * KENAPA TIDAK PAKAI window function SQL?
     * Window function (SUM OVER) butuh MySQL 8+ dan lebih sulit di-port ke
     * SQLite saat testing. Running total di PHP cukup efisien untuk ≤365
     * titik per request.
     */
    public function balanceHistory(Request $request, string $id): JsonResponse
    {
        $wallet = $this->findFamilyWallet($request, $id);
        if (!$wallet) {
            return $this->notFoundResponse();
        }

        $period = $request->input('period', '30d');
        $granularity = $request->input('granularity');

        // ============= Tentukan startDate & default granularity =============
        $now = Carbon::now()->endOfDay();
        $startDate = match ($period) {
            '7d' => Carbon::now()->subDays(6)->startOfDay(),
            '30d' => Carbon::now()->subDays(29)->startOfDay(),
            '90d' => Carbon::now()->subDays(89)->startOfDay(),
            '1y' => Carbon::now()->subYear()->addDay()->startOfDay(),
            'all' => null, // null = sejak wallet dibuat
            default => Carbon::now()->subDays(29)->startOfDay(),
        };

        // Auto-pilih granularity berbasis rentang waktu supaya chart tidak
        // terlalu padat atau terlalu jarang.
        if (!$granularity) {
            $granularity = match ($period) {
                '7d', '30d' => 'daily',
                '90d' => 'daily',
                '1y' => 'weekly',
                'all' => 'monthly',
                default => 'daily',
            };
        }
        if (!in_array($granularity, ['daily', 'weekly', 'monthly'])) {
            $granularity = 'daily';
        }

        $initialBalance = (float) ($wallet->initial_balance ?? 0);

        // ============= Saldo awal periode =============
        // Semua transaksi SEBELUM startDate dijumlah untuk dapat baseline.
        $baseline = $initialBalance;
        if ($startDate !== null) {
            $priorTotals = $wallet->transactions()
                ->whereDate('transaction_date', '<', $startDate->toDateString())
                ->selectRaw("
                    COALESCE(SUM(CASE WHEN type IN ('income', 'transfer_in') THEN amount ELSE 0 END), 0) as masuk,
                    COALESCE(SUM(CASE WHEN type IN ('expense', 'transfer_out') THEN amount ELSE 0 END), 0) as keluar
                ")->first();
            $baseline += (float) $priorTotals->masuk - (float) $priorTotals->keluar;
        }

        // ============= Delta per tanggal dalam periode =============
        // Ambil per hari dulu, lalu agregasi ke bucket di PHP supaya
        // driver-agnostic (tidak bergantung WEEK() / DATE_FORMAT MySQL).
        $bucketQuery = $wallet->transactions();
        if ($startDate !== null) {
            $bucketQuery->whereDate('transaction_date', '>=', $startDate->toDateString());
        }
        $rawDeltas = $bucketQuery
            ->selectRaw("
                transaction_date as tx_date,
                COALESCE(SUM(CASE WHEN type IN ('income', 'transfer_in') THEN amount ELSE 0 END), 0) as masuk,
                COALESCE(SUM(CASE WHEN type IN ('expense', 'transfer_out') THEN amount ELSE 0 END), 0) as keluar
            ")
            ->groupBy('transaction_date')
            ->orderBy('transaction_date')
            ->get();

        // Rekap ke bucket sesuai granularity.
        $deltasByBucket = [];
        foreach ($rawDeltas as $row) {
            $date = Carbon::parse($row->tx_date);
            $key = $this->bucketKey($date, $granularity);
            if (!isset($deltasByBucket[$key])) {
                $deltasByBucket[$key] = ['masuk' => 0, 'keluar' => 0];
            }
            $deltasByBucket[$key]['masuk'] += (float) $row->masuk;
            $deltasByBucket[$key]['keluar'] += (float) $row->keluar;
        }

        // ============= Generate deret bucket lengkap =============
        // Bucket kosong diisi delta 0 supaya chart kontinu (tidak ada
        // loncatan tanggal).
        $bucketStart = $startDate ?? ($wallet->created_at
            ? Carbon::parse($wallet->created_at)->startOfDay()
            : $now->copy()->startOfDay());
        $buckets = $this->enumerateBuckets($bucketStart, $now, $granularity);

        // ============= Bangun running total =============
        $running = $baseline;
        $points = [];
        foreach ($buckets as $bucketDate) {
            $key = $this->bucketKey($bucketDate, $granularity);
            $masuk = $deltasByBucket[$key]['masuk'] ?? 0.0;
            $keluar = $deltasByBucket[$key]['keluar'] ?? 0.0;
            $delta = $masuk - $keluar;
            $running += $delta;
            $points[] = [
                'date' => $bucketDate->toDateString(),
                'balance' => round($running, 2),
                'delta' => round($delta, 2),
            ];
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'wallet_id' => $wallet->id,
                'wallet_name' => $wallet->name,
                'period' => $period,
                'granularity' => $granularity,
                'baseline' => round($baseline, 2),
                'current_balance' => $points ? $points[count($points) - 1]['balance'] : $baseline,
                'points' => $points,
            ],
        ]);
    }

    /**
     * Bangun key bucket dari tanggal:
     * - daily   → 'YYYY-MM-DD'
     * - weekly  → tanggal Senin awal minggu (YYYY-MM-DD, tetap sortable)
     * - monthly → 'YYYY-MM'
     */
    private function bucketKey(Carbon $date, string $granularity): string
    {
        return match ($granularity) {
            'monthly' => $date->format('Y-m'),
            'weekly' => $date->copy()->startOfWeek()->format('Y-m-d'),
            default => $date->format('Y-m-d'),
        };
    }

    /**
     * Enumerate titik awal bucket dari start ke end (inclusive).
     * Return array Carbon.
     *
     * Safety: dibatasi 400 titik supaya payload tidak membengkak kalau
     * user minta period=all untuk wallet yang sudah bertahun-tahun.
     */
    private function enumerateBuckets(Carbon $start, Carbon $end, string $granularity): array
    {
        $out = [];
        $cursor = match ($granularity) {
            'monthly' => $start->copy()->startOfMonth(),
            'weekly' => $start->copy()->startOfWeek(),
            default => $start->copy()->startOfDay(),
        };
        $limit = $end->copy();
        $maxPoints = 400;

        while ($cursor->lte($limit) && count($out) < $maxPoints) {
            $out[] = $cursor->copy();
            match ($granularity) {
                'monthly' => $cursor->addMonth(),
                'weekly' => $cursor->addWeek(),
                default => $cursor->addDay(),
            };
        }

        return $out;
    }

    // ==================== HELPER METHODS ====================

    /**
     * Cari wallet milik keluarga user.
     * Return null jika tidak ditemukan (bukan milik keluarga ini).
     */
    private function findFamilyWallet(Request $request, string $id): ?Wallet
    {
        $familyId = $request->user()->familyMember->family_id;

        return Wallet::where('family_id', $familyId)
            ->where('id', $id)
            ->first();
    }

    /**
     * Format wallet untuk response API.
     * Menambahkan info budget bulan ini (override atau default).
     */
    private function formatWallet(Wallet $wallet): array
    {
        $now = now();

        // Cek apakah ada budget override untuk bulan ini
        $budgetOverride = $wallet->budgets()
            ->where('month', $now->month)
            ->where('year', $now->year)
            ->first();

        // Budget efektif: override jika ada, default jika tidak
        $effectiveBudget = $budgetOverride
            ? (float) $budgetOverride->amount
            : (float) $wallet->default_budget;

        // Agregasi 4 tipe sekaligus (expense/income/transfer_in/transfer_out)
        // dalam 1 query — lebih efisien dari 4 query terpisah.
        $totals = $wallet->transactions()
            ->whereMonth('transaction_date', $now->month)
            ->whereYear('transaction_date', $now->year)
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

        // ==================== SALDO KUMULATIF (mirip rekening bank) ====================
        // Saldo = saldo awal + SEMUA income + transfer_in - expense - transfer_out
        // across all time, bukan cuma bulan ini. Ini yang biasanya user cari saat
        // ingin tahu "berapa uang di dompet ini sekarang?".
        $allTimeTotals = $wallet->transactions()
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

        return [
            'id' => $wallet->id,
            'name' => $wallet->name,
            'color' => $wallet->color,
            'icon' => $wallet->icon,
            'type' => $wallet->type,
            'default_budget' => (float) $wallet->default_budget,
            'initial_balance' => $initialBalance,
            // Saldo kumulatif wallet mirip rekening bank: mencakup semua transaksi
            // sejak wallet dibuat, bukan hanya bulan berjalan.
            'balance' => $cumulativeBalance,
            'savings_target' => $wallet->savings_target ? (float) $wallet->savings_target : null,
            'alert_threshold' => $wallet->alert_threshold,
            'description' => $wallet->description,
            'is_pinned' => $wallet->is_pinned,
            'is_active' => $wallet->is_active,
            'deleted_at' => $wallet->deleted_at,
            'created_at' => $wallet->created_at,
            // Data budget bulan ini
            'current_month' => [
                'budget' => $effectiveBudget,
                'is_override' => $budgetOverride !== null,
                'spent' => $spent,                 // hanya type=expense (untuk progress budget)
                'income' => $income,               // hanya type=income (gaji, bonus)
                'transfer_in' => $transferIn,      // uang masuk dari wallet lain
                'transfer_out' => $transferOut,    // uang keluar dipindah ke wallet lain
                // Saldo efektif wallet bulan ini
                'balance' => $income + $transferIn - $spent - $transferOut,
                'remaining' => $effectiveBudget - $spent,
                'percentage' => $effectiveBudget > 0
                    ? round(($spent / $effectiveBudget) * 100, 1)
                    : 0,
            ],
        ];
    }

    /**
     * Response 404 standar.
     */
    private function notFoundResponse(string $message = 'Dompet tidak ditemukan.'): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], 404);
    }
}
