/**
 * ==========================================================================
 * Recurring Transaction API Service — Endpoint Transaksi Berulang
 * ==========================================================================
 *
 * Fungsi-fungsi untuk berkomunikasi dengan API recurring transaction:
 * - index   : Daftar semua recurring (+ filter & sorting)
 * - store   : Buat recurring baru (Admin)
 * - show    : Detail satu recurring
 * - update  : Update recurring (Admin)
 * - destroy : Hapus recurring (Admin)
 * - toggle  : Pause/resume recurring (Admin)
 * - execute : Eksekusi manual — buat transaksi sekarang (Admin)
 *
 * CONTOH PEMAKAIAN:
 * ```js
 * import { recurringTransactionApi } from '@/api/recurringTransaction';
 *
 * // Ambil semua recurring aktif
 * const { data } = await recurringTransactionApi.index({ is_active: 1 });
 *
 * // Buat recurring baru
 * await recurringTransactionApi.store({
 *   wallet_id: 'uuid', type: 'expense', amount: 500000,
 *   description: 'Cicilan rumah', frequency: 'monthly', start_date: '2026-05-01'
 * });
 * ```
 */

import api from "./index";

export const recurringTransactionApi = {
    /**
     * Ambil daftar recurring transaction keluarga.
     * GET /api/v1/recurring-transactions
     *
     * @param {object} params - Query parameters (opsional):
     *   - type: 'income' | 'expense' | 'transfer'
     *   - frequency: 'daily' | 'weekly' | 'monthly' | 'yearly'
     *   - is_active: 1 | 0
     *   - wallet_id: UUID (match wallet_id ATAU to_wallet_id)
     *   - sort: 'description' | 'amount' | 'next_due_date' | 'created_at'
     *   - order: 'asc' | 'desc'
     */
    index(params = {}) {
        return api.get("/recurring-transactions", { params });
    },

    /**
     * Buat recurring transaction baru (Admin only).
     * POST /api/v1/recurring-transactions
     *
     * @param {object} data - Field:
     *   - wallet_id (wajib) : dompet sumber
     *   - to_wallet_id      : wajib HANYA kalau type='transfer', wallet tujuan
     *   - type              : 'income' | 'expense' | 'transfer'
     *   - amount, description, frequency, start_date, end_date?
     */
    store(data) {
        return api.post("/recurring-transactions", data);
    },

    /**
     * Ambil detail satu recurring transaction.
     * GET /api/v1/recurring-transactions/{id}
     */
    show(id) {
        return api.get(`/recurring-transactions/${id}`);
    },

    /**
     * Update recurring transaction (Admin only).
     * PUT /api/v1/recurring-transactions/{id}
     */
    update(id, data) {
        return api.put(`/recurring-transactions/${id}`, data);
    },

    /**
     * Hapus recurring transaction (Admin only).
     * DELETE /api/v1/recurring-transactions/{id}
     */
    destroy(id) {
        return api.delete(`/recurring-transactions/${id}`);
    },

    /**
     * Toggle pause/resume recurring (Admin only).
     * PATCH /api/v1/recurring-transactions/{id}/toggle
     */
    toggle(id) {
        return api.patch(`/recurring-transactions/${id}/toggle`);
    },

    /**
     * Eksekusi manual — buat 1 transaksi sekarang (Admin only).
     * POST /api/v1/recurring-transactions/{id}/execute
     */
    execute(id) {
        return api.post(`/recurring-transactions/${id}/execute`);
    },
};
