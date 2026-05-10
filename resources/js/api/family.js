/**
 * ==========================================================================
 * Family API Service — Endpoint Keluarga
 * ==========================================================================
 *
 * Fungsi-fungsi untuk berkomunikasi dengan API keluarga:
 * - show            : Detail keluarga + daftar anggota
 * - update          : Update nama keluarga (Admin)
 * - regenerateCode  : Buat kode invite baru (Admin)
 * - join            : Gabung keluarga via kode invite
 * - leave           : Keluar dari keluarga
 * - updateRole      : Ubah role anggota (Admin)
 * - removeMember    : Keluarkan anggota (Admin)
 */

import api from './index';

export const familyApi = {
    /**
     * Ambil detail keluarga beserta daftar anggota.
     * GET /api/v1/family
     * Return: { status, data: { id, name, invite_code, members: [...] } }
     */
    show() {
        return api.get('/family');
    },

    /**
     * Update nama keluarga (Admin only).
     * PUT /api/v1/family
     * Body: { name }
     */
    update(data) {
        return api.put('/family', data);
    },

    /**
     * Generate kode invite baru (Admin only).
     * Kode lama otomatis tidak berlaku lagi.
     * POST /api/v1/family/regenerate-code
     */
    regenerateCode() {
        return api.post('/family/regenerate-code');
    },

    /**
     * Gabung ke keluarga menggunakan kode invite.
     * POST /api/v1/family/join
     * Body: { invite_code }
     */
    join(inviteCode) {
        return api.post('/family/join', { invite_code: inviteCode });
    },

    /**
     * Buat keluarga baru (user jadi admin/kepala keluarga).
     * POST /api/v1/family/create
     * Body: { name }
     */
    create(name) {
        return api.post('/family/create', { name });
    },

    /**
     * Keluar dari keluarga.
     * POST /api/v1/family/leave
     */
    leave() {
        return api.post('/family/leave');
    },

    /**
     * Ubah role anggota keluarga (Admin only).
     * PUT /api/v1/family/members/{memberId}/role
     * Body: { role: 'admin'|'member'|'viewer' }
     */
    updateRole(memberId, role) {
        return api.put(`/family/members/${memberId}/role`, { role });
    },

    /**
     * Keluarkan anggota dari keluarga (Admin only).
     * DELETE /api/v1/family/members/{memberId}
     */
    removeMember(memberId) {
        return api.delete(`/family/members/${memberId}`);
    },
};
