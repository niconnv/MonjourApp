/**
 * ==========================================================================
 * Transfer API Service — Endpoint Transfer Antar Wallet
 * ==========================================================================
 *
 * Fungsi untuk berkomunikasi dengan API transfer (Fase 11):
 * - store   : Pindah uang dari 1 wallet ke wallet lain (keduanya milik keluarga sama)
 * - show    : Detail pasangan transfer (transfer_out + transfer_in) by group_id
 * - destroy : Hapus transfer (cascade hapus kedua sisi sekaligus)
 *
 * KONSEP:
 * Transfer TIDAK dicatat sebagai income/expense keluarga, hanya pindah kantong.
 * Tapi MENGURANGI saldo wallet asal dan MENAMBAH saldo wallet tujuan.
 *
 * CONTOH PEMAKAIAN:
 * ```js
 * import { transferApi } from '@/api/transfer';
 *
 * await transferApi.store({
 *   from_wallet_id: 'uuid-utama',
 *   to_wallet_id: 'uuid-makan',
 *   amount: 500000,
 *   description: 'Alokasi budget Makan April',
 * });
 * ```
 */

import api from './index';

export const transferApi = {
    /**
     * Buat transfer baru antar 2 wallet.
     * POST /api/v1/transfers
     *
     * @param {object} data
     *   - from_wallet_id (UUID): wallet asal (saldo berkurang)
     *   - to_wallet_id   (UUID): wallet tujuan (saldo bertambah)
     *   - amount         (number): jumlah > 0
     *   - description    (string): keterangan wajib
     *   - note           (string, opsional): catatan detail
     *   - transaction_date (YYYY-MM-DD, opsional): default hari ini
     */
    store(data) {
        return api.post('/transfers', data);
    },

    /**
     * Detail pasangan transfer berdasarkan transfer_group_id.
     * GET /api/v1/transfers/{groupId}
     */
    show(groupId) {
        return api.get(`/transfers/${groupId}`);
    },

    /**
     * Edit transfer — update kedua sisi sekaligus (amount, description,
     * note, transaction_date). Wallet asal/tujuan TIDAK bisa diganti.
     * PATCH /api/v1/transfers/{groupId}
     *
     * @param {string} groupId
     * @param {object} data
     *   - amount           (number, wajib): jumlah baru > 0
     *   - description      (string, wajib): keterangan
     *   - note             (string, opsional)
     *   - transaction_date (YYYY-MM-DD, opsional)
     */
    update(groupId, data) {
        return api.patch(`/transfers/${groupId}`, data);
    },

    /**
     * Hapus transfer — kedua sisi (transfer_out + transfer_in) sekaligus.
     * DELETE /api/v1/transfers/{groupId}
     */
    destroy(groupId) {
        return api.delete(`/transfers/${groupId}`);
    },
};
