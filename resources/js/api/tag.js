/**
 * ==========================================================================
 * Tag API Service — Endpoint Tag/Label Transaksi
 * ==========================================================================
 *
 * Tag adalah label fleksibel untuk kategorisasi transaksi.
 * Setiap keluarga punya set tag sendiri.
 *
 * FUNGSI:
 * - index   : Daftar semua tag keluarga (+ jumlah transaksi)
 * - store   : Buat tag baru
 * - show    : Detail tag
 * - update  : Update tag (admin only)
 * - destroy : Hapus tag (admin only)
 */

import api from './index';

export const tagApi = {
    /**
     * Ambil daftar tag.
     * GET /api/v1/tags
     *
     * @param {object} params - { search?, sort?, order? }
     */
    index(params = {}) {
        return api.get('/tags', { params });
    },

    /**
     * Buat tag baru.
     * POST /api/v1/tags
     *
     * @param {object} data - { name, color? }
     */
    store(data) {
        return api.post('/tags', data);
    },

    /**
     * Detail satu tag.
     * GET /api/v1/tags/{id}
     */
    show(id) {
        return api.get(`/tags/${id}`);
    },

    /**
     * Update tag (Admin only).
     * PUT /api/v1/tags/{id}
     */
    update(id, data) {
        return api.put(`/tags/${id}`, data);
    },

    /**
     * Hapus tag (Admin only).
     * DELETE /api/v1/tags/{id}
     */
    destroy(id) {
        return api.delete(`/tags/${id}`);
    },
};
