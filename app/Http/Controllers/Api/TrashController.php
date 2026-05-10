<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * ==========================================================================
 * TrashController — Manajemen Soft Delete Lintas Resource
 * ==========================================================================
 *
 * Resource yang menggunakan soft delete di MonjourApp:
 * - Wallet
 * - Transaction
 *
 * Soft delete artinya data TIDAK benar-benar dihapus dari DB, tapi ditandai
 * kolom `deleted_at`. Keuntungan: user bisa restore kalau salah hapus.
 *
 * ENDPOINT di controller ini:
 * - GET    /api/v1/trash          → list semua item trash (wallets + transactions)
 * - DELETE /api/v1/trash          → empty trash (force delete semua)
 * - DELETE /api/v1/trash/expired  → force delete item > 30 hari (manual trigger,
 *                                    biasanya dijalankan otomatis via scheduler)
 *
 * RESTORE & FORCE DELETE per-resource tetap di controller masing-masing
 * (WalletController::restore, TransactionController::restore, dll) karena
 * butuh authorization dan business logic yang spesifik.
 *
 * SCOPE KELUARGA:
 * Semua query dibatasi ke family_id user. User hanya lihat/hapus trash keluarganya.
 *
 * @tags Trash
 */
class TrashController extends Controller
{
    /**
     * Jumlah hari sebelum trash boleh di-purge otomatis.
     * Diambil dari config agar mudah diubah tanpa edit code.
     */
    private const RETENTION_DAYS = 30;

    /**
     * List semua item di trash (lintas resource).
     *
     * Response:
     * {
     *   "wallets": [...],        // wallet yang di-soft-delete
     *   "transactions": [...],   // transaksi yang di-soft-delete
     *   "counts": { "wallets": 2, "transactions": 15, "total": 17 },
     *   "retention_days": 30
     * }
     *
     * Query param optional:
     * - resource=wallets|transactions → hanya satu tipe
     * - limit (default 50)            → batasi per resource
     */
    public function index(Request $request): JsonResponse
    {
        $familyId = $request->user()->familyMember->family_id;
        $resource = $request->query('resource');
        $limit = (int) $request->query('limit', 50);

        $data = [];

        // Wallet (admin saja yang bisa hapus, tapi siapa saja boleh lihat)
        if (!$resource || $resource === 'wallets') {
            $data['wallets'] = Wallet::onlyTrashed()
                ->where('family_id', $familyId)
                ->orderByDesc('deleted_at')
                ->limit($limit)
                ->get();
        }

        // Transaction (include relasi ringan agar FE bisa tampilkan konteks)
        if (!$resource || $resource === 'transactions') {
            $data['transactions'] = Transaction::onlyTrashed()
                ->where('family_id', $familyId)
                ->with(['wallet:id,name,color,icon', 'user:id,name'])
                ->orderByDesc('deleted_at')
                ->limit($limit)
                ->get();
        }

        // Hitung total di DB (bukan sekadar array count, agar akurat saat pakai limit)
        $counts = [
            'wallets' => Wallet::onlyTrashed()->where('family_id', $familyId)->count(),
            'transactions' => Transaction::onlyTrashed()->where('family_id', $familyId)->count(),
        ];
        $counts['total'] = $counts['wallets'] + $counts['transactions'];

        return response()->json([
            'status' => 'success',
            'data' => array_merge($data, [
                'counts' => $counts,
                'retention_days' => self::RETENTION_DAYS,
            ]),
        ]);
    }

    /**
     * Kosongkan trash (force delete semua item trash milik keluarga user).
     *
     * HANYA ADMIN yang boleh memanggil endpoint ini (pasang middleware di route).
     *
     * TRANSAKSI DB:
     * Force delete dibungkus DB::transaction agar atomic — kalau salah satu
     * gagal, tidak ada data yang terhapus setengah-setengah.
     */
    public function empty(Request $request): JsonResponse
    {
        $familyId = $request->user()->familyMember->family_id;

        $deletedCounts = DB::transaction(function () use ($familyId) {
            // Force delete transaksi (termasuk attachment via cascade relasi di DB)
            $trashedTx = Transaction::onlyTrashed()->where('family_id', $familyId)->count();
            Transaction::onlyTrashed()->where('family_id', $familyId)->forceDelete();

            // Force delete wallet (cascade akan menghapus transaksi terkait jika ada)
            $trashedWallet = Wallet::onlyTrashed()->where('family_id', $familyId)->count();
            Wallet::onlyTrashed()->where('family_id', $familyId)->forceDelete();

            return [
                'transactions' => $trashedTx,
                'wallets' => $trashedWallet,
            ];
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Trash berhasil dikosongkan.',
            'data' => [
                'deleted' => $deletedCounts,
                'total' => array_sum($deletedCounts),
            ],
        ]);
    }

    /**
     * Purge item trash yang usianya > 30 hari (manual trigger).
     *
     * Biasanya dijalankan otomatis via scheduled command `trash:purge`.
     * Endpoint ini berguna untuk admin yang mau bersihkan sekarang juga.
     */
    public function purgeExpired(Request $request): JsonResponse
    {
        $familyId = $request->user()->familyMember->family_id;
        $cutoff = now()->subDays(self::RETENTION_DAYS);

        $deleted = DB::transaction(function () use ($familyId, $cutoff) {
            $txCount = Transaction::onlyTrashed()
                ->where('family_id', $familyId)
                ->where('deleted_at', '<', $cutoff)
                ->count();
            Transaction::onlyTrashed()
                ->where('family_id', $familyId)
                ->where('deleted_at', '<', $cutoff)
                ->forceDelete();

            $walletCount = Wallet::onlyTrashed()
                ->where('family_id', $familyId)
                ->where('deleted_at', '<', $cutoff)
                ->count();
            Wallet::onlyTrashed()
                ->where('family_id', $familyId)
                ->where('deleted_at', '<', $cutoff)
                ->forceDelete();

            return ['transactions' => $txCount, 'wallets' => $walletCount];
        });

        return response()->json([
            'status' => 'success',
            'message' => "Berhasil purge item trash > " . self::RETENTION_DAYS . ' hari.',
            'data' => [
                'deleted' => $deleted,
                'total' => array_sum($deleted),
                'cutoff_date' => $cutoff->toDateTimeString(),
            ],
        ]);
    }
}
