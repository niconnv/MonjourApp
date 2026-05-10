<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\BulkTransactionRequest;
use App\Http\Requests\Api\StoreTransactionRequest;
use App\Http\Requests\Api\UpdateTransactionRequest;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\ActivityLogger;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * ==========================================================================
 * TransactionController — Kelola Transaksi Keuangan
 * ==========================================================================
 *
 * Controller inti aplikasi — CRUD transaksi pemasukan/pengeluaran.
 *
 * FITUR:
 * - index      : List dengan filter lengkap + pagination + search + sort
 * - store      : Buat transaksi tunggal (dengan tag)
 * - bulkStore  : Buat banyak transaksi sekaligus (max 100)
 * - show       : Detail transaksi + attachment + tag
 * - update     : Update transaksi (replace tag jika dikirim)
 * - destroy    : Soft delete ke trash
 * - restore    : Restore dari trash
 * - forceDelete: Hapus permanen + hapus semua attachment
 *
 * AKSES:
 * - Semua anggota keluarga (admin/member) bisa CRUD transaksi.
 * - Role "viewer" hanya bisa lihat (tidak bisa create/update/delete)
 *   — enforcement via middleware family-role:admin,member di routes.
 *
 * ACTIVITY LOG:
 * Setiap create/update/delete otomatis dicatat ke activity_logs
 * via ActivityLogger service.
 *
 * @tags Transactions
 */
class TransactionController extends Controller
{
    /**
     * List transaksi keluarga dengan filter, search, sort, pagination.
     *
     * Query parameters:
     * - wallet_id       : Filter by wallet
     * - user_id         : Filter by user pencatat
     * - type            : income | expense
     * - source          : recurring | manual (dari transaksi berulang atau dicatat manual)
     * - date_from       : YYYY-MM-DD — tanggal awal
     * - date_to         : YYYY-MM-DD — tanggal akhir
     * - min_amount      : Jumlah minimum
     * - max_amount      : Jumlah maksimum
     * - search          : Cari di description/note (LIKE %...%)
     * - tag_ids         : Array UUID tag (transaksi harus punya SEMUA tag ini)
     * - trashed         : only | with (untuk lihat soft-deleted)
     * - sort            : transaction_date | amount | created_at (default: transaction_date)
     * - order           : asc | desc (default: desc)
     * - per_page        : Jumlah item per halaman (default: 20, max: 100)
     */
    public function index(Request $request): JsonResponse
    {
        $familyId = $request->user()->familyMember->family_id;

        // Mulai query, eager load relasi supaya hemat N+1 query
        $query = Transaction::where('family_id', $familyId)
            ->with([
                'wallet:id,name,color,icon,type',
                'user:id,name,avatar',
                'tags:id,name,color',
                'attachments:id,transaction_id,file_name,file_type,file_size',
                'recurringTransaction:id,description,frequency',
            ]);

        // Filter trashed
        if ($request->trashed === 'only') {
            $query->onlyTrashed();
        } elseif ($request->trashed === 'with') {
            $query->withTrashed();
        }

        // Filter by wallet
        if ($request->filled('wallet_id')) {
            $query->where('wallet_id', $request->wallet_id);
        }

        // Filter by user
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by type.
        // Nilai khusus 'transfer' → cocokkan ke DUA tipe (transfer_in + transfer_out)
        // supaya filter UI "Transfer" menampilkan kedua sisi pasangan transfer.
        if ($request->filled('type')) {
            if ($request->type === 'transfer') {
                $query->whereIn('type', ['transfer_in', 'transfer_out']);
            } else {
                $query->where('type', $request->type);
            }
        }

        // Filter by source (recurring vs manual)
        // recurring = transaksi otomatis dari template berulang
        // manual    = transaksi yang dicatat langsung oleh user
        if ($request->filled('source')) {
            if ($request->source === 'recurring') {
                $query->whereNotNull('recurring_transaction_id');
            } elseif ($request->source === 'manual') {
                $query->whereNull('recurring_transaction_id');
            }
        }

        // Filter range tanggal
        if ($request->filled('date_from')) {
            $query->whereDate('transaction_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('transaction_date', '<=', $request->date_to);
        }

        // Filter range amount
        if ($request->filled('min_amount')) {
            $query->where('amount', '>=', $request->min_amount);
        }
        if ($request->filled('max_amount')) {
            $query->where('amount', '<=', $request->max_amount);
        }

        // Search di description + note
        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', $search)
                    ->orWhere('note', 'like', $search);
            });
        }

        // Filter by tags (transaksi harus punya SEMUA tag yang diminta)
        if ($request->filled('tag_ids') && is_array($request->tag_ids)) {
            foreach ($request->tag_ids as $tagId) {
                $query->whereHas('tags', function ($q) use ($tagId) {
                    $q->where('tags.id', $tagId);
                });
            }
        }

        // Sorting — validasi whitelist
        $sort = $request->input('sort', 'transaction_date');
        $order = $request->input('order', 'desc');
        $allowedSorts = ['transaction_date', 'amount', 'created_at'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'transaction_date';
        }
        $query->orderBy($sort, $order)
            ->orderBy('created_at', 'desc'); // Secondary sort untuk stable order

        // Pagination — batasi per_page biar tidak dibuat terlalu besar oleh client
        $perPage = min((int) $request->input('per_page', 20), 100);
        $transactions = $query->paginate($perPage);

        return response()->json([
            'status' => 'success',
            'data' => $transactions->items(),
            'meta' => [
                'current_page' => $transactions->currentPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
                'last_page' => $transactions->lastPage(),
                'from' => $transactions->firstItem(),
                'to' => $transactions->lastItem(),
            ],
        ]);
    }

    /**
     * Buat transaksi baru.
     *
     * Dibungkus DB::transaction agar create transaksi + attach tag jadi atomic.
     * Kalau attach tag gagal, seluruh proses di-rollback.
     */
    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $user = $request->user();
        $familyId = $user->familyMember->family_id;

        // ==================== ATOMIC: LOCK + CEK SALDO + INSERT ====================
        // Untuk expense, kita lock row wallet dulu (SELECT ... FOR UPDATE),
        // hitung saldo, baru putuskan lanjut atau rollback. Ini mencegah race
        // condition: dua request expense paralel bisa sama-sama lihat saldo
        // cukup kalau cek-nya tidak di-serialize lewat lock.
        //
        // Untuk income tidak perlu lock — saldo selalu bertambah, tidak ada
        // resiko saldo minus.
        $transaction = DB::transaction(function () use ($request, $user, $familyId) {
            if ($request->type === 'expense') {
                $wallet = Wallet::where('family_id', $familyId)
                    ->where('id', $request->wallet_id)
                    ->lockForUpdate()
                    ->first();

                if ($wallet) {
                    $balance = $wallet->calculateBalance();
                    if ($balance < (float) $request->amount) {
                        throw new HttpResponseException(response()->json([
                            'status' => 'error',
                            'message' => sprintf(
                                'Saldo dompet "%s" tidak cukup. Saldo saat ini: Rp %s, dibutuhkan: Rp %s.',
                                $wallet->name,
                                number_format($balance, 0, ',', '.'),
                                number_format((float) $request->amount, 0, ',', '.'),
                            ),
                            'errors' => [
                                'amount' => ['Saldo dompet tidak mencukupi untuk pengeluaran ini.'],
                            ],
                        ], 422));
                    }
                }
            }

            // Buat transaksi
            $transaction = Transaction::create([
                'family_id' => $familyId,
                'user_id' => $user->id,
                'wallet_id' => $request->wallet_id,
                'type' => $request->type,
                'amount' => $request->amount,
                'description' => $request->description,
                'note' => $request->note,
                'transaction_date' => $request->transaction_date ?? now()->toDateString(),
            ]);

            // Attach tag jika ada
            if ($request->filled('tag_ids')) {
                $transaction->tags()->attach($request->tag_ids);
            }

            return $transaction;
        });

        // Load relasi untuk response + activity log
        $transaction->load(['wallet:id,name,color,icon', 'tags:id,name,color', 'user:id,name']);

        // Catat aktivitas
        $typeLabel = $transaction->type === 'income' ? 'pemasukan' : 'pengeluaran';
        ActivityLogger::created(
            $transaction,
            "{$user->name} mencatat {$typeLabel} Rp " . number_format($transaction->amount, 0, ',', '.') . " di dompet {$transaction->wallet->name}",
            ['amount' => (float) $transaction->amount, 'type' => $transaction->type]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Transaksi berhasil dicatat.',
            'data' => $transaction,
        ], 201);
    }

    /**
     * Buat banyak transaksi sekaligus.
     *
     * Semua transaksi dibuat dalam satu DB transaction — either all or nothing.
     */
    public function bulkStore(BulkTransactionRequest $request): JsonResponse
    {
        $user = $request->user();
        $familyId = $user->familyMember->family_id;
        $items = $request->transactions;

        // Kelompokkan expense per wallet — dipakai untuk validasi saldo batch.
        $expensesByWallet = [];
        foreach ($items as $item) {
            if (($item['type'] ?? null) === 'expense') {
                $wid = $item['wallet_id'];
                $expensesByWallet[$wid] = ($expensesByWallet[$wid] ?? 0) + (float) $item['amount'];
            }
        }

        $createdIds = DB::transaction(function () use ($items, $user, $familyId, $expensesByWallet) {
            // ==================== ATOMIC: LOCK + CEK SALDO ====================
            // Lock SEMUA wallet yang kena expense dalam satu shot, dengan urutan
            // ID-ascending untuk mencegah deadlock antar batch paralel.
            if (! empty($expensesByWallet)) {
                $lockIds = array_keys($expensesByWallet);
                sort($lockIds);

                $wallets = Wallet::where('family_id', $familyId)
                    ->whereIn('id', $lockIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                foreach ($expensesByWallet as $walletId => $totalExpense) {
                    $wallet = $wallets[$walletId] ?? null;
                    if (! $wallet) continue;

                    $balance = $wallet->calculateBalance();
                    if ($balance < $totalExpense) {
                        throw new HttpResponseException(response()->json([
                            'status' => 'error',
                            'message' => sprintf(
                                'Saldo dompet "%s" tidak cukup untuk batch ini. Saldo: Rp %s, total dibutuhkan: Rp %s.',
                                $wallet->name,
                                number_format($balance, 0, ',', '.'),
                                number_format($totalExpense, 0, ',', '.'),
                            ),
                        ], 422));
                    }
                }
            }

            $ids = [];

            foreach ($items as $item) {
                $tx = Transaction::create([
                    'family_id' => $familyId,
                    'user_id' => $user->id,
                    'wallet_id' => $item['wallet_id'],
                    'type' => $item['type'],
                    'amount' => $item['amount'],
                    'description' => $item['description'],
                    'note' => $item['note'] ?? null,
                    'transaction_date' => $item['transaction_date'] ?? now()->toDateString(),
                ]);

                if (!empty($item['tag_ids'])) {
                    $tx->tags()->attach($item['tag_ids']);
                }

                $ids[] = $tx->id;
            }

            return $ids;
        });

        // Ambil semua transaksi yang baru dibuat beserta relasinya
        $created = Transaction::whereIn('id', $createdIds)
            ->with(['wallet:id,name,color,icon', 'tags:id,name,color'])
            ->get();

        // Catat 1 activity log untuk seluruh batch (biar tidak spam log)
        if ($created->isNotEmpty()) {
            $first = $created->first();
            ActivityLogger::log(
                'created',
                $first,
                "{$user->name} mencatat " . count($createdIds) . " transaksi sekaligus",
                ['count' => count($createdIds), 'transaction_ids' => $createdIds]
            );
        }

        return response()->json([
            'status' => 'success',
            'message' => count($createdIds) . ' transaksi berhasil dicatat.',
            'data' => $created,
            'meta' => ['count' => count($createdIds)],
        ], 201);
    }

    /**
     * Detail transaksi.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $transaction = $this->findFamilyTransaction($request, $id, withTrashed: true);
        if (!$transaction) {
            return $this->notFoundResponse();
        }

        $transaction->load([
            'wallet:id,name,color,icon,type',
            'user:id,name,avatar',
            'tags:id,name,color',
            'attachments',
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $transaction,
        ]);
    }

    /**
     * Update transaksi.
     *
     * Kalau tag_ids dikirim → replace semua tag lama dengan yang baru (sync).
     * Kalau tag_ids tidak dikirim → tag tetap apa adanya.
     */
    public function update(UpdateTransactionRequest $request, string $id): JsonResponse
    {
        $transaction = $this->findFamilyTransaction($request, $id);
        if (!$transaction) {
            return $this->notFoundResponse();
        }

        $user = $request->user();
        $oldValues = $transaction->only(['wallet_id', 'type', 'amount', 'description', 'note', 'transaction_date']);

        // ==================== ATOMIC: LOCK + CEK SALDO + UPDATE ====================
        // Kalau update mengubah ke tipe expense / pindah wallet / naikin amount,
        // saldo wallet baru harus dicek. Semua dijalankan di dalam DB::transaction
        // dengan lockForUpdate supaya race-safe (lihat catatan di method store()).
        $newType = $request->input('type', $transaction->type);
        $newAmount = (float) $request->input('amount', $transaction->amount);
        $newWalletId = $request->input('wallet_id', $transaction->wallet_id);

        DB::transaction(function () use ($request, $transaction, $newType, $newAmount, $newWalletId) {
            if ($newType === 'expense') {
                $targetWallet = Wallet::where('family_id', $transaction->family_id)
                    ->where('id', $newWalletId)
                    ->lockForUpdate()
                    ->first();

                if ($targetWallet) {
                    // Saldo saat ini SUDAH memperhitungkan transaksi lama. Kita
                    // "batalkan" efek lama dulu, baru bandingkan dengan amount baru.
                    $balance = $targetWallet->calculateBalance();

                    if ($transaction->wallet_id === $newWalletId) {
                        if ($transaction->type === 'expense' || $transaction->type === 'transfer_out') {
                            $balance += (float) $transaction->amount;
                        } elseif ($transaction->type === 'income' || $transaction->type === 'transfer_in') {
                            $balance -= (float) $transaction->amount;
                        }
                    }

                    if ($balance < $newAmount) {
                        throw new HttpResponseException(response()->json([
                            'status' => 'error',
                            'message' => sprintf(
                                'Saldo dompet "%s" tidak cukup untuk perubahan ini. Saldo tersedia: Rp %s, dibutuhkan: Rp %s.',
                                $targetWallet->name,
                                number_format($balance, 0, ',', '.'),
                                number_format($newAmount, 0, ',', '.'),
                            ),
                            'errors' => [
                                'amount' => ['Saldo dompet tidak mencukupi untuk perubahan ini.'],
                            ],
                        ], 422));
                    }
                }
            }

            // Update field dasar (exclude tag_ids karena itu relasi terpisah)
            $transaction->update(collect($request->validated())->except('tag_ids')->toArray());

            // Sync tag jika dikirim
            if ($request->has('tag_ids')) {
                $transaction->tags()->sync($request->tag_ids ?? []);
            }
        });

        $transaction->load(['wallet:id,name,color,icon', 'tags:id,name,color', 'user:id,name']);

        // Catat perubahan ke activity log
        $changes = collect($request->validated())
            ->except('tag_ids')
            ->filter(fn($value, $key) => ($oldValues[$key] ?? null) != $value)
            ->map(fn($value, $key) => ['old' => $oldValues[$key] ?? null, 'new' => $value])
            ->toArray();

        if (!empty($changes) || $request->has('tag_ids')) {
            ActivityLogger::updated(
                $transaction,
                "{$user->name} mengubah transaksi \"{$transaction->description}\"",
                $changes
            );
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Transaksi berhasil diperbarui.',
            'data' => $transaction,
        ]);
    }

    /**
     * Soft delete transaksi (pindah ke trash).
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $transaction = $this->findFamilyTransaction($request, $id);
        if (!$transaction) {
            return $this->notFoundResponse();
        }

        $user = $request->user();
        $description = $transaction->description;

        $transaction->delete();

        ActivityLogger::deleted(
            $transaction,
            "{$user->name} menghapus transaksi \"{$description}\"",
            ['amount' => (float) $transaction->amount]
        );

        return response()->json([
            'status' => 'success',
            'message' => "Transaksi \"{$description}\" dipindahkan ke trash.",
        ]);
    }

    /**
     * Restore transaksi dari trash.
     */
    public function restore(Request $request, string $id): JsonResponse
    {
        $familyId = $request->user()->familyMember->family_id;

        $transaction = Transaction::onlyTrashed()
            ->where('family_id', $familyId)
            ->where('id', $id)
            ->first();

        if (!$transaction) {
            return $this->notFoundResponse('Transaksi tidak ditemukan di trash.');
        }

        $transaction->restore();

        ActivityLogger::restored(
            $transaction,
            "{$request->user()->name} me-restore transaksi \"{$transaction->description}\""
        );

        return response()->json([
            'status' => 'success',
            'message' => "Transaksi \"{$transaction->description}\" berhasil di-restore.",
            'data' => $transaction,
        ]);
    }

    /**
     * Hapus permanen transaksi beserta semua attachment (file fisik juga).
     */
    public function forceDelete(Request $request, string $id): JsonResponse
    {
        $familyId = $request->user()->familyMember->family_id;

        $transaction = Transaction::withTrashed()
            ->where('family_id', $familyId)
            ->where('id', $id)
            ->with('attachments')
            ->first();

        if (!$transaction) {
            return $this->notFoundResponse();
        }

        $description = $transaction->description;

        DB::transaction(function () use ($transaction) {
            // Hapus file fisik dari storage untuk setiap attachment
            foreach ($transaction->attachments as $attachment) {
                Storage::disk('local')->delete($attachment->file_path);
                $attachment->forceDelete();
            }

            // Tag pivot otomatis terhapus via cascade
            $transaction->forceDelete();
        });

        return response()->json([
            'status' => 'success',
            'message' => "Transaksi \"{$description}\" dihapus permanen.",
        ]);
    }

    // ==================== HELPER METHODS ====================

    /**
     * Cari transaksi milik keluarga user.
     *
     * @param bool $withTrashed Kalau true, termasuk yang sudah di-soft-delete
     */
    private function findFamilyTransaction(Request $request, string $id, bool $withTrashed = false): ?Transaction
    {
        $familyId = $request->user()->familyMember->family_id;

        $query = Transaction::where('family_id', $familyId)->where('id', $id);
        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->first();
    }

    private function notFoundResponse(string $message = 'Transaksi tidak ditemukan.'): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], 404);
    }
}
