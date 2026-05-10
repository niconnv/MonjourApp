/**
 * ==========================================================================
 * Role Request API Service — Pengajuan Jadi Kepala Keluarga
 * ==========================================================================
 *
 * Fungsi-fungsi untuk berkomunikasi dengan API pengajuan role:
 * - store     : Kirim pengajuan jadi kepala keluarga
 * - index     : Daftar semua pengajuan (Admin only)
 * - myRequest : Lihat pengajuan sendiri
 * - cancel    : Batalkan pengajuan yang masih pending
 * - approve   : Setujui pengajuan (Admin only)
 * - reject    : Tolak pengajuan (Admin only)
 *
 * ALUR PENGAJUAN:
 * 1. Member → store({ reason }) → status 'pending'
 * 2. Admin  → index() → lihat daftar pengajuan
 * 3. Admin  → approve(id) → pemohon jadi admin, admin lama jadi member
 *         atau reject(id)  → pengajuan ditolak
 */

import api from './index';

export const roleRequestApi = {
    /**
     * Kirim pengajuan jadi kepala keluarga.
     * POST /api/v1/family/role-requests
     * Body: { reason? }
     */
    store(data = {}) {
        return api.post('/family/role-requests', data);
    },

    /**
     * Daftar semua pengajuan di keluarga (Admin only).
     * GET /api/v1/family/role-requests
     * Query: { status?: 'pending'|'approved'|'rejected' }
     */
    index(params = {}) {
        return api.get('/family/role-requests', { params });
    },

    /**
     * Lihat pengajuan sendiri.
     * GET /api/v1/family/role-requests/my
     */
    myRequest() {
        return api.get('/family/role-requests/my');
    },

    /**
     * Batalkan pengajuan yang masih pending.
     * DELETE /api/v1/family/role-requests/{id}
     */
    cancel(id) {
        return api.delete(`/family/role-requests/${id}`);
    },

    /**
     * Setujui pengajuan (Admin only).
     * POST /api/v1/family/role-requests/{id}/approve
     * Body: { admin_note? }
     */
    approve(id, data = {}) {
        return api.post(`/family/role-requests/${id}/approve`, data);
    },

    /**
     * Tolak pengajuan (Admin only).
     * POST /api/v1/family/role-requests/{id}/reject
     * Body: { admin_note? }
     */
    reject(id, data = {}) {
        return api.post(`/family/role-requests/${id}/reject`, data);
    },
};
