/**
 * ==========================================================================
 * API Service — Axios Instance dengan JWT Interceptor
 * ==========================================================================
 *
 * File ini membuat instance Axios yang sudah dikonfigurasi untuk:
 * 1. Base URL ke /api/v1 (semua request otomatis ke prefix ini)
 * 2. Otomatis menambahkan JWT token ke setiap request (Authorization header)
 * 3. Otomatis handle token expired (401) → redirect ke login
 *
 * CARA PAKAI:
 * import api from '@/api';
 * const response = await api.get('/wallets');
 * const response = await api.post('/transactions', { amount: 50000 });
 *
 * KENAPA BUAT INSTANCE SENDIRI (bukan pakai axios global)?
 * - Konfigurasi terpusat di satu file
 * - Interceptor hanya berlaku untuk API MonjourApp
 * - Tidak mengganggu library lain yang mungkin pakai axios
 */

import axios from 'axios';
import router from '@/router';

// Buat instance Axios khusus untuk MonjourApp API
const api = axios.create({
    baseURL: '/api/v1',
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
    },
});

/**
 * REQUEST INTERCEPTOR
 * Dijalankan SEBELUM setiap request dikirim ke server.
 * Tugasnya: menambahkan JWT token ke header Authorization.
 *
 * Contoh hasil:
 * Authorization: Bearer eyJhbGciOiJIUzI1NiIs...
 */
api.interceptors.request.use((config) => {
    const token = localStorage.getItem('auth_token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    return config;
});

/**
 * RESPONSE INTERCEPTOR
 * Dijalankan SETELAH response diterima dari server.
 * Tugasnya: handle error 401 (token expired/invalid).
 *
 * Jika server return 401:
 * 1. Hapus token dari localStorage (sudah tidak valid)
 * 2. Redirect user ke halaman login
 *
 * Error selain 401 tetap di-throw agar bisa di-catch di komponen.
 */
api.interceptors.response.use(
    // Response sukses: langsung return
    (response) => response,

    // Response error: cek apakah 401
    (error) => {
        if (error.response?.status === 401) {
            localStorage.removeItem('auth_token');
            localStorage.removeItem('auth_user');
            router.push({ name: 'login' });
        }
        return Promise.reject(error);
    }
);

export default api;
