<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\CreateTransferRequest;
use App\Http\Requests\Api\UpdateTransferRequest;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Services\ActivityLogger;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * ==========================================================================
 * TransferController — Transfer Antar Wallet
 * ==========================================================================
 *
 * Menyediakan endpoint untuk memindahkan uang antar wallet dalam keluarga
 * yang sama. Transfer direpresentasikan sebagai DUA transaksi berpasangan:
 * - transfer_out di wallet asal (mengurangi saldo wallet asal)
 * - transfer_in  di wallet tujuan (menambah saldo wallet tujuan)
 * Keduanya dihubungkan lewat kolom `transfer_group_id` (UUID sama).
 *
 * KENAPA DIPISAH DARI TransactionController?
 * - Payload berbeda (from + to wallet, bukan 1 wallet).
 * - Operasi atomik — harus di dalam DB transaction supaya kalau gagal
 *   salah satu, keduanya batal.
 * - Cascade delete/restore: hapus satu sisi harus menghapus pasangannya.
 *
 * EFEK KE SUMMARY:
 * Transfer TIDAK dihitung sebagai income/expense keluarga — uangnya tidak
 * masuk/keluar keluarga, cuma pindah kantong. Tapi tetap memengaruhi saldo
 * tiap wallet (berguna untuk tracking alokasi per kantong).
 *
 * @tags Transfers
 */
class TransferController extends Controller
{
    /**
     * Buat transfer baru antar 2 wallet.
     *
     * Alur:
     * 1. Generate UUID `transfer_group_id` baru
     * 2. Insert 2 rows transactions dalam DB::transaction
     * 3. Log aktivitas (1 entry "transfer" untuk pasangan)
     * 4. Return pair lengkap sebagai response
     */
    public function store(CreateTransferRequest $request): JsonResponse
    {
        $user = $request->user();
        $familyId = $user->familyMember->family_id;
        $transferGroupId = (string) Str::uuid();
        $date = $request->input('transaction_date') ?? now()->toDateString();

        // Ambil nama wallet dulu (tanpa lock) untuk log — lock sebenarnya
        // dilakukan di dalam DB::transaction di bawah.
        $wallets = Wallet::whereIn('id', [$request->from_wallet_id, $request->to_wallet_id])
            ->get()
            ->keyBy('id');

        $fromWallet = $wallets[$request->from_wallet_id];
        $toWallet = $wallets[$request->to_wallet_id];

        // ==================== ATOMIC: LOCK + CEK SALDO + INSERT ====================
        // Supaya tidak ada race condition (dua transfer paralel sama-sama lihat
        // saldo cukup lalu keduanya lolos), kita:
        // 1. Lock row wallet asal & tujuan dengan SELECT ... FOR UPDATE
        // 2. Hitung saldo (query SUM ini aman karena row wallet dikunci)
        // 3. Jika saldo kurang → throw HttpResponseException → auto-rollback
        // 4. Jika cukup → insert 2 transaksi → commit, lock dilepas.
        //
        // Urutan lock (ID terkecil dulu) penting untuk mencegah deadlock antar
        // dua transaksi paralel yang saling mengunci dalam urutan berbeda.
        [$outTx, $inTx] = DB::transaction(function () use ($request, $user, $familyId, $transferGroupId, $date) {
            $ids = [$request->from_wallet_id, $request->to_wallet_id];
            sort($ids); // kunci dalam urutan konsisten untuk hindari deadlock

            $locked = Wallet::whereIn('id', $ids)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $fromLocked = $locked[$request->from_wallet_id];
            $fromBalance = $fromLocked->calculateBalance();

            if ($fromBalance < (float) $request->amount) {
                // HttpResponseException membatalkan DB transaction (rollback)
                // dan langsung mengirim response 422 ke client.
                throw new HttpResponseException(response()->json([
                    'status' => 'error',
                    'message' => sprintf(
                        'Saldo dompet "%s" tidak cukup. Saldo: Rp %s, akan ditransfer: Rp %s.',
                        $fromLocked->name,
                        number_format($fromBalance, 0, ',', '.'),
                        number_format((float) $request->amount, 0, ',', '.'),
                    ),
                    'errors' => [
                        'amount' => ['Saldo dompet asal tidak mencukupi untuk transfer ini.'],
                    ],
                ], 422));
            }

            $outTx = Transaction::create([
                'family_id' => $familyId,
                'user_id' => $user->id,
                'wallet_id' => $request->from_wallet_id,
                'transfer_group_id' => $transferGroupId,
                'type' => 'transfer_out',
                'amount' => $request->amount,
                'description' => $request->description,
                'note' => $request->note,
                'transaction_date' => $date,
            ]);

            $inTx = Transaction::create([
                'family_id' => $familyId,
                'user_id' => $user->id,
                'wallet_id' => $request->to_wallet_id,
                'transfer_group_id' => $transferGroupId,
                'type' => 'transfer_in',
                'amount' => $request->amount,
                'description' => $request->description,
                'note' => $request->note,
                'transaction_date' => $date,
            ]);

            return [$outTx, $inTx];
        });

        // 1 entry activity log untuk satu aksi transfer (bukan 2 entries)
        ActivityLogger::log(
            action: 'created',
            subject: $outTx,
            description: sprintf(
                '%s mentransfer Rp %s dari %s ke %s',
                $user->name,
                number_format($request->amount, 0, ',', '.'),
                $fromWallet->name,
                $toWallet->name,
            ),
            properties: [
                'transfer_group_id' => $transferGroupId,
                'from_wallet' => $fromWallet->name,
                'to_wallet' => $toWallet->name,
                'amount' => (float) $request->amount,
            ],
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Transfer berhasil dicatat.',
            'data' => [
                'transfer_group_id' => $transferGroupId,
                'out' => $outTx->load('wallet:id,name,color,icon'),
                'in' => $inTx->load('wallet:id,name,color,icon'),
            ],
        ], 201);
    }

    /**
     * Detail 1 transfer (pasangan transfer_out + transfer_in) berdasarkan group_id.
     */
    public function show(Request $request, string $groupId): JsonResponse
    {
        $user = $request->user();
        $familyId = $user->familyMember->family_id;

        $pair = Transaction::with('wallet:id,name,color,icon')
            ->where('family_id', $familyId)
            ->where('transfer_group_id', $groupId)
            ->get();

        if ($pair->count() !== 2) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transfer tidak ditemukan.',
            ], 404);
        }

        $out = $pair->firstWhere('type', 'transfer_out');
        $in = $pair->firstWhere('type', 'transfer_in');

        return response()->json([
            'status' => 'success',
            'data' => [
                'transfer_group_id' => $groupId,
                'out' => $out,
                'in' => $in,
            ],
        ]);
    }

    /**
     * Edit transfer (update KEDUA sisi sekaligus).
     *
     * Alur:
     * 1. Cari pasangan transfer by `transfer_group_id` (harus 2 rows).
     * 2. Lock wallet asal & tujuan + pasangan transaksi dengan `lockForUpdate()`.
     * 3. Jika `amount` baru > amount lama (selisih > 0) → cek apakah saldo
     *    wallet asal masih cukup untuk menanggung kenaikan tsb.
     *    Rumus cek: saldo_skrg + amount_lama >= amount_baru
     *    (Karena saldo sekarang sudah dikurangi amount_lama, jadi kita
     *    "kembalikan" dulu secara virtual sebelum bandingkan dengan amount_baru.)
     * 4. Update KEDUA rows (amount, description, note, transaction_date).
     * 5. Log activity `updated`.
     *
     * KENAPA TIDAK PAKAI delete-lalu-create?
     * - Delete-create bikin `transfer_group_id` baru → putus jejak history.
     * - Update in-place lebih efisien & menjaga integritas activity log.
     */
    public function update(UpdateTransferRequest $request, string $groupId): JsonResponse
    {
        $user = $request->user();
        $familyId = $user->familyMember->family_id;
        $newAmount = (float) $request->amount;
        $date = $request->input('transaction_date');

        $pair = DB::transaction(function () use ($request, $groupId, $familyId, $newAmount, $date) {
            // Ambil pasangan transfer — pastikan milik keluarga user.
            $pair = Transaction::where('family_id', $familyId)
                ->where('transfer_group_id', $groupId)
                ->lockForUpdate()
                ->get();

            if ($pair->count() !== 2) {
                throw new HttpResponseException(response()->json([
                    'status' => 'error',
                    'message' => 'Transfer tidak ditemukan.',
                ], 404));
            }

            $out = $pair->firstWhere('type', 'transfer_out');
            $in = $pair->firstWhere('type', 'transfer_in');
            $oldAmount = (float) $out->amount;

            // Lock kedua wallet dalam urutan ID menaik (hindari deadlock).
            $walletIds = [$out->wallet_id, $in->wallet_id];
            sort($walletIds);
            $wallets = Wallet::whereIn('id', $walletIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $fromWallet = $wallets[$out->wallet_id];

            // Jika amount naik, pastikan saldo wallet asal masih menanggung.
            // Saldo saat ini sudah memperhitungkan amount LAMA (sudah dikurangi).
            // Jadi: available = saldo_skrg + amount_lama  (kembalikan secara virtual)
            //       harus >= amount_baru.
            if ($newAmount > $oldAmount) {
                $currentBalance = $fromWallet->calculateBalance();
                $available = $currentBalance + $oldAmount;

                if ($available < $newAmount) {
                    throw new HttpResponseException(response()->json([
                        'status' => 'error',
                        'message' => sprintf(
                            'Saldo dompet "%s" tidak cukup untuk menaikkan jumlah transfer. Tersedia: Rp %s, diminta: Rp %s.',
                            $fromWallet->name,
                            number_format($available, 0, ',', '.'),
                            number_format($newAmount, 0, ',', '.'),
                        ),
                        'errors' => [
                            'amount' => ['Saldo dompet asal tidak mencukupi untuk jumlah transfer baru.'],
                        ],
                    ], 422));
                }
            }

            // Update KEDUA sisi dengan field yang sama (amount, desc, note, date).
            $updateData = [
                'amount' => $newAmount,
                'description' => $request->description,
                'note' => $request->note,
            ];
            if ($date !== null) {
                $updateData['transaction_date'] = $date;
            }

            $out->update($updateData);
            $in->update($updateData);

            return ['out' => $out->fresh(), 'in' => $in->fresh(), 'from' => $fromWallet];
        });

        ActivityLogger::log(
            action: 'updated',
            subject: $pair['out'],
            description: sprintf(
                '%s mengubah transfer menjadi Rp %s',
                $user->name,
                number_format($newAmount, 0, ',', '.'),
            ),
            properties: [
                'transfer_group_id' => $groupId,
                'new_amount' => $newAmount,
            ],
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Transfer berhasil diperbarui.',
            'data' => [
                'transfer_group_id' => $groupId,
                'out' => $pair['out']->load('wallet:id,name,color,icon'),
                'in' => $pair['in']->load('wallet:id,name,color,icon'),
            ],
        ]);
    }

    /**
     * Soft-delete transfer (hapus KEDUA sisi sekaligus).
     * Supaya tidak ada saldo ganjil di salah satu wallet setelah delete.
     */
    public function destroy(Request $request, string $groupId): JsonResponse
    {
        $user = $request->user();
        $familyId = $user->familyMember->family_id;

        $pair = Transaction::where('family_id', $familyId)
            ->where('transfer_group_id', $groupId)
            ->get();

        if ($pair->count() !== 2) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transfer tidak ditemukan.',
            ], 404);
        }

        DB::transaction(function () use ($pair) {
            foreach ($pair as $tx) {
                $tx->delete(); // soft delete (ada trait SoftDeletes)
            }
        });

        ActivityLogger::log(
            action: 'deleted',
            subject: $pair->first(),
            description: sprintf('%s menghapus transfer Rp %s',
                $user->name,
                number_format((float) $pair->first()->amount, 0, ',', '.'),
            ),
            properties: ['transfer_group_id' => $groupId],
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Transfer berhasil dihapus.',
        ]);
    }
}
