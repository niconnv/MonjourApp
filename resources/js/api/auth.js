/**
 * ==========================================================================
 * Auth API Service — Endpoint Autentikasi
 * ==========================================================================
 *
 * Fungsi-fungsi untuk berkomunikasi dengan API auth:
 * - register : Daftar akun baru
 * - login    : Masuk dan dapatkan JWT token
 * - logout   : Keluar dan invalidate token
 * - me       : Ambil data user yang sedang login
 * - refresh  : Perpanjang token yang hampir expired
 */

import api from './index';

export const authApi = {
    /**
     * Register akun baru.
     * POST /api/v1/auth/register
     * Body: { name, email, password, password_confirmation }
     * Return: { status, message, data: { access_token, token_type, expires_in } }
     */
    register(data) {
        return api.post('/auth/register', data);
    },

    /**
     * Login dan dapatkan JWT token.
     * POST /api/v1/auth/login
     * Body: { email, password }
     * Return: { status, message, data: { access_token, token_type, expires_in } }
     */
    login(credentials) {
        return api.post('/auth/login', credentials);
    },

    /**
     * Logout — invalidate JWT token di server.
     * POST /api/v1/auth/logout
     * Header: Authorization: Bearer <token>
     */
    logout() {
        return api.post('/auth/logout');
    },

    /**
     * Ambil data user yang sedang login.
     * GET /api/v1/auth/me
     * Header: Authorization: Bearer <token>
     * Return: { status, data: { id, name, email, ... } }
     */
    me() {
        return api.get('/auth/me');
    },

    /**
     * Refresh JWT token yang hampir expired.
     * POST /api/v1/auth/refresh
     * Header: Authorization: Bearer <token_lama>
     * Return: { status, data: { access_token, ... } }
     */
    refresh() {
        return api.post('/auth/refresh');
    },
};
