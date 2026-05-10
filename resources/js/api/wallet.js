/**
 * ==========================================================================
 * Wallet API Service — Endpoint Dompet/Kantong Keluarga
 * ==========================================================================
 *
 * Fungsi-fungsi untuk berkomunikasi dengan API wallet:
 * - index       : Daftar semua wallet (+ filter & sorting)
 * - store       : Buat wallet baru (Admin)
 * - show        : Detail satu wallet
 * - update      : Update wallet (Admin)
 * - destroy     : Soft delete / pindahkan ke trash (Admin)
 * - restore     : Restore dari trash (Admin)
 * - forceDelete : Hapus permanen (Admin)
 * - togglePin   : Pin/unpin wallet (semua anggota)
 *
 * BUDGET OVERRIDE:
 * - getBudgets     : List budget override per bulan
 * - upsertBudget   : Set/update budget bulan tertentu (Admin)
 * - deleteBudget   : Reset budget ke default (Admin)
 *
 * CONTOH PEMAKAIAN:
 * ```js
 * import { walletApi } from '@/api/wallet';
 *
 * // Ambil semua wallet aktif
 * const { data } = await walletApi.index({ type: 'regular', is_active: 1 });
 *
 * // Buat wallet baru
 * await walletApi.store({ name: 'Makan', type: 'regular', default_budget: 2000000 });
 * ```
 */

import api from './index';

export const walletApi = {
    /**
     * Ambil daftar wallet keluarga.
     * GET /api/v1/wallets
     *
     * @param {object} params - Query parameters (opsional):
     *   - type: 'regular' | 'savings'
     *   - is_pinned: 1 | 0
     *   - is_active: 1 | 0
     *   - trashed: 'only' | 'with'
     *   - sort: 'name' | 'created_at' | 'default_budget' | 'type'
     *   - order: 'asc' | 'desc'
     */
    index(params = {}) {
        return api.get('/wallets', { params });
    },

    /**
     * Buat wallet baru (Admin only).
     * POST /api/v1/wallets
     *
     * @param {object} data - { name, type, default_budget, color?, icon?, savings_target?, alert_threshold?, description? }
     */
    store(data) {
        return api.post('/wallets', data);
    },

    /**
     * Ambil detail satu wallet.
     * GET /api/v1/wallets/{id}
     */
    show(id) {
        return api.get(`/wallets/${id}`);
    },

    /**
     * Update wallet (Admin only).
     * PUT /api/v1/wallets/{id}
     *
     * @param {string} id - UUID wallet
     * @param {object} data - Field yang ingin diupdate
     */
    update(id, data) {
        return api.put(`/wallets/${id}`, data);
    },

    /**
     * Soft delete wallet — pindahkan ke trash (Admin only).
     * DELETE /api/v1/wallets/{id}
     */
    destroy(id) {
        return api.delete(`/wallets/${id}`);
    },

    /**
     * Restore wallet dari trash (Admin only).
     * PATCH /api/v1/wallets/{id}/restore
     */
    restore(id) {
        return api.patch(`/wallets/${id}/restore`);
    },

    /**
     * Hapus wallet permanen — TIDAK bisa dibatalkan (Admin only).
     * DELETE /api/v1/wallets/{id}/force
     */
    forceDelete(id) {
        return api.delete(`/wallets/${id}/force`);
    },

    /**
     * Toggle pin/unpin wallet (semua anggota).
     * Wallet yang di-pin tampil di posisi teratas.
     * PATCH /api/v1/wallets/{id}/pin
     */
    togglePin(id) {
        return api.patch(`/wallets/${id}/pin`);
    },

    /**
     * Ambil histori saldo wallet (untuk line chart).
     * GET /api/v1/wallets/{id}/balance-history
     *
     * @param {string} id - UUID wallet
     * @param {object} params
     *   - period: '7d' | '30d' | '90d' | '1y' | 'all' (default '30d')
     *   - granularity: 'daily' | 'weekly' | 'monthly' (opsional, auto)
     *
     * Return data:
     *   - baseline: saldo awal periode
     *   - current_balance: saldo akhir (sama dengan poin terakhir)
     *   - points: [{ date, balance, delta }, ...]
     */
    getBalanceHistory(id, params = {}) {
        return api.get(`/wallets/${id}/balance-history`, { params });
    },

    // ==================== BUDGET OVERRIDE ====================

    /**
     * Ambil daftar budget override untuk wallet tertentu.
     * GET /api/v1/wallets/{id}/budgets
     */
    getBudgets(walletId) {
        return api.get(`/wallets/${walletId}/budgets`);
    },

    /**
     * Set atau update budget bulan tertentu (Admin only).
     * PUT /api/v1/wallets/{id}/budgets/{year}/{month}
     *
     * @param {string} walletId - UUID wallet
     * @param {number} year - Tahun (contoh: 2026)
     * @param {number} month - Bulan (1-12)
     * @param {number} amount - Jumlah budget
     */
    upsertBudget(walletId, year, month, amount) {
        return api.put(`/wallets/${walletId}/budgets/${year}/${month}`, { amount });
    },

    /**
     * Reset budget bulan tertentu ke default (Admin only).
     * DELETE /api/v1/wallets/{id}/budgets/{year}/{month}
     */
    deleteBudget(walletId, year, month) {
        return api.delete(`/wallets/${walletId}/budgets/${year}/${month}`);
    },
};
