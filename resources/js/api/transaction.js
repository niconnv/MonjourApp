/**
 * ==========================================================================
 * Transaction API Service — Endpoint Transaksi
 * ==========================================================================
 *
 * Fungsi-fungsi untuk berkomunikasi dengan API transaksi:
 * - index       : Daftar transaksi (+ filter, search, sort, pagination)
 * - store       : Buat transaksi baru
 * - bulkStore   : Buat banyak transaksi sekaligus
 * - show        : Detail transaksi
 * - update      : Update transaksi
 * - destroy     : Soft delete ke trash
 * - restore     : Restore dari trash
 * - forceDelete : Hapus permanen (admin only)
 *
 * ATTACHMENT:
 * - uploadAttachments : Upload satu/banyak file lampiran
 * - downloadAttachment: Download file lampiran (return Blob)
 * - deleteAttachment  : Hapus lampiran
 *
 * CONTOH PEMAKAIAN:
 * ```js
 * import { transactionApi } from '@/api/transaction';
 *
 * // List transaksi bulan ini, tipe expense
 * const { data } = await transactionApi.index({
 *   type: 'expense',
 *   date_from: '2026-04-01',
 *   date_to: '2026-04-30',
 *   per_page: 20,
 * });
 *
 * // Buat transaksi baru
 * await transactionApi.store({
 *   wallet_id: '...',
 *   type: 'expense',
 *   amount: 50000,
 *   description: 'Belanja pasar',
 *   tag_ids: ['...'],
 * });
 * ```
 */

import api from './index';

export const transactionApi = {
    /**
     * Ambil daftar transaksi dengan filter.
     * GET /api/v1/transactions
     *
     * @param {object} params - Query params (opsional):
     *   - wallet_id, user_id, type (income|expense)
     *   - date_from, date_to (YYYY-MM-DD)
     *   - min_amount, max_amount
     *   - search (cari di description/note)
     *   - tag_ids (array UUID — transaksi harus punya SEMUA tag ini)
     *   - trashed ('only' | 'with')
     *   - sort, order, per_page (default 20, max 100)
     */
    index(params = {}) {
        return api.get('/transactions', { params });
    },

    /**
     * Buat transaksi baru.
     * POST /api/v1/transactions
     *
     * @param {object} data - { wallet_id, type, amount, description, note?, transaction_date?, tag_ids? }
     */
    store(data) {
        return api.post('/transactions', data);
    },

    /**
     * Buat banyak transaksi sekaligus (max 100).
     * POST /api/v1/transactions/bulk
     *
     * @param {Array} transactions - Array of transaction objects
     */
    bulkStore(transactions) {
        return api.post('/transactions/bulk', { transactions });
    },

    /**
     * Detail satu transaksi (+ wallet, user, tags, attachments).
     * GET /api/v1/transactions/{id}
     */
    show(id) {
        return api.get(`/transactions/${id}`);
    },

    /**
     * Update transaksi.
     * Jika tag_ids dikirim, akan replace semua tag lama.
     * PUT /api/v1/transactions/{id}
     */
    update(id, data) {
        return api.put(`/transactions/${id}`, data);
    },

    /**
     * Soft delete — pindahkan ke trash.
     * DELETE /api/v1/transactions/{id}
     */
    destroy(id) {
        return api.delete(`/transactions/${id}`);
    },

    /**
     * Restore dari trash.
     * PATCH /api/v1/transactions/{id}/restore
     */
    restore(id) {
        return api.patch(`/transactions/${id}/restore`);
    },

    /**
     * Hapus permanen (Admin only).
     * DELETE /api/v1/transactions/{id}/force
     */
    forceDelete(id) {
        return api.delete(`/transactions/${id}/force`);
    },

    // ==================== ATTACHMENTS ====================

    /**
     * Upload satu atau banyak lampiran ke transaksi.
     * POST /api/v1/transactions/{id}/attachments
     *
     * @param {string} transactionId
     * @param {FileList|Array<File>} files
     */
    uploadAttachments(transactionId, files) {
        const formData = new FormData();
        // Harus kirim sebagai array: files[] di Laravel = files di JS
        Array.from(files).forEach((file) => {
            formData.append('files[]', file);
        });
        return api.post(`/transactions/${transactionId}/attachments`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
    },

    /**
     * Download lampiran (return Blob untuk di-save ke disk).
     * GET /api/v1/transactions/{id}/attachments/{attachmentId}
     */
    downloadAttachment(transactionId, attachmentId) {
        return api.get(
            `/transactions/${transactionId}/attachments/${attachmentId}`,
            { responseType: 'blob' }
        );
    },

    /**
     * Hapus lampiran.
     * DELETE /api/v1/transactions/{id}/attachments/{attachmentId}
     */
    deleteAttachment(transactionId, attachmentId) {
        return api.delete(`/transactions/${transactionId}/attachments/${attachmentId}`);
    },
};
