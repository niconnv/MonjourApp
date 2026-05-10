/**
 * ==========================================================================
 * Profile API Service — Endpoint Profil User
 * ==========================================================================
 *
 * Fungsi-fungsi untuk berkomunikasi dengan API profil:
 * - update       : Update data profil (nama, email, timezone, dll)
 * - uploadAvatar : Upload foto profil
 * - deleteAvatar : Hapus foto profil
 * - changePassword : Ubah password
 */

import api from './index';

export const profileApi = {
    /**
     * Update data profil user.
     * PUT /api/v1/profile
     * Body: { name?, email?, timezone?, locale?, theme? }
     */
    update(data) {
        return api.put('/profile', data);
    },

    /**
     * Upload foto profil (avatar).
     * POST /api/v1/profile/avatar
     * Body: FormData dengan field 'avatar' (file gambar)
     *
     * PENTING: Gunakan FormData karena mengirim file,
     * bukan JSON biasa. Header Content-Type otomatis jadi multipart/form-data.
     */
    uploadAvatar(file) {
        const formData = new FormData();
        formData.append('avatar', file);
        return api.post('/profile/avatar', formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        });
    },

    /**
     * Hapus foto profil (kembali ke default).
     * DELETE /api/v1/profile/avatar
     */
    deleteAvatar() {
        return api.delete('/profile/avatar');
    },

    /**
     * Ubah password.
     * PUT /api/v1/profile/password
     * Body: { current_password, password, password_confirmation }
     */
    changePassword(data) {
        return api.put('/profile/password', data);
    },
};
