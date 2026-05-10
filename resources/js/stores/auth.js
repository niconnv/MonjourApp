/**
 * ==========================================================================
 * Auth Store — State Management untuk Autentikasi
 * ==========================================================================
 *
 * Pinia store yang menyimpan data autentikasi secara global:
 * - user   : data user yang sedang login (null jika belum login)
 * - token  : JWT token untuk akses API
 *
 * KENAPA PAKAI STORE (bukan simpan di komponen)?
 * Karena data auth dibutuhkan di banyak tempat:
 * - Topbar (tampilkan nama user)
 * - Sidebar (tampilkan role)
 * - API interceptor (kirim token)
 * - Route guard (cek sudah login atau belum)
 *
 * SINKRONISASI DENGAN LOCALSTORAGE:
 * Token & user juga disimpan di localStorage agar tetap ada
 * setelah browser di-refresh. Saat store di-inisialisasi,
 * data diambil dari localStorage.
 */

import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { authApi } from '@/api/auth';
import router from '@/router';

/**
 * Helper: parse JSON dari localStorage dengan aman.
 * Jika data rusak atau tidak valid, return null (bukan throw error).
 * Ini mencegah halaman blank putih jika localStorage berisi data korup.
 */
function safeJsonParse(value) {
    if (!value || value === 'undefined') return null;
    try {
        return JSON.parse(value);
    } catch {
        return null;
    }
}

export const useAuthStore = defineStore('auth', () => {
    // ==================== STATE ====================

    /**
     * Data user yang sedang login.
     * Diambil dari localStorage saat pertama kali (agar persist setelah refresh).
     * Format: { id, name, email, avatar, timezone, locale, theme, family }
     *
     * SAFETY: Dibungkus try-catch karena localStorage bisa berisi data korup
     * (misalnya string "undefined" yang tidak bisa di-parse JSON).
     */
    const user = ref(safeJsonParse(localStorage.getItem('auth_user')));

    /**
     * JWT access token.
     * Digunakan oleh Axios interceptor untuk Authorization header.
     */
    const token = ref(localStorage.getItem('auth_token') || null);

    /**
     * Flag loading saat proses auth sedang berjalan.
     * Berguna untuk menampilkan spinner di tombol login/register.
     */
    const loading = ref(false);

    // ==================== GETTERS (COMPUTED) ====================

    /** Apakah user sudah login? (ada token = sudah login) */
    const isAuthenticated = computed(() => !!token.value);

    /** Nama user yang sedang login (untuk ditampilkan di UI) */
    const userName = computed(() => user.value?.name || '');

    /** Email user yang sedang login */
    const userEmail = computed(() => user.value?.email || '');

    /**
     * Data keluarga user (dari endpoint /auth/me).
     * Format: { id, name, invite_code, role } atau null jika belum punya keluarga.
     */
    const family = computed(() => user.value?.family || null);

    /** Role user di keluarga (admin/member/viewer) */
    const familyRole = computed(() => family.value?.role || null);

    /** Apakah user adalah admin keluarga? */
    const isAdmin = computed(() => familyRole.value === 'admin');

    /** Apakah user sudah punya keluarga? */
    const hasFamily = computed(() => !!family.value);

    // ==================== ACTIONS ====================

    /**
     * Simpan token dan user ke state + localStorage.
     * Dipanggil setelah login atau register berhasil.
     *
     * @param {string} newToken - JWT access token dari server
     * @param {object} newUser  - Data user dari server
     */
    function setAuth(newToken, newUser) {
        token.value = newToken;
        user.value = newUser;
        localStorage.setItem('auth_token', newToken);
        localStorage.setItem('auth_user', JSON.stringify(newUser));
    }

    /**
     * Hapus semua data auth (logout).
     * Membersihkan state dan localStorage.
     */
    function clearAuth() {
        token.value = null;
        user.value = null;
        localStorage.removeItem('auth_token');
        localStorage.removeItem('auth_user');
    }

    /**
     * Register akun baru.
     * Setelah berhasil, langsung login (simpan token) dan redirect ke dashboard.
     *
     * @param {object} data - { name, email, password, password_confirmation }
     * @returns {object} response dari server
     * @throws Error jika registrasi gagal (email sudah dipakai, dll)
     */
    async function register(data) {
        loading.value = true;
        try {
            const response = await authApi.register(data);
            const { access_token } = response.data.data;

            // Simpan token, lalu ambil data user
            setAuth(access_token, null);
            await fetchUser();

            // Redirect ke dashboard
            router.push({ name: 'dashboard' });

            return response;
        } finally {
            loading.value = false;
        }
    }

    /**
     * Login dengan email & password.
     * Simpan token, ambil data user, redirect ke dashboard.
     *
     * @param {object} credentials - { email, password }
     * @returns {object} response dari server
     * @throws Error jika login gagal (email/password salah)
     */
    async function login(credentials) {
        loading.value = true;
        try {
            const response = await authApi.login(credentials);
            const { access_token } = response.data.data;

            // Simpan token, lalu ambil data user
            setAuth(access_token, null);
            await fetchUser();

            // Redirect ke dashboard
            router.push({ name: 'dashboard' });

            return response;
        } finally {
            loading.value = false;
        }
    }

    /**
     * Logout — invalidate token di server, hapus data lokal.
     * Selalu redirect ke login, bahkan jika API call gagal.
     */
    async function logout() {
        try {
            await authApi.logout();
        } catch {
            // Token mungkin sudah expired, tidak masalah
        } finally {
            clearAuth();
            router.push({ name: 'login' });
        }
    }

    /**
     * Ambil data user yang sedang login dari server.
     * Dipanggil setelah login/register untuk mendapatkan data lengkap user.
     * Juga dipanggil saat app di-mount untuk verifikasi token masih valid.
     */
    async function fetchUser() {
        try {
            const response = await authApi.me();
            user.value = response.data.data;
            localStorage.setItem('auth_user', JSON.stringify(user.value));
        } catch {
            // Token tidak valid → bersihkan auth
            clearAuth();
        }
    }

    // ==================== RETURN ====================

    return {
        // State
        user,
        token,
        loading,

        // Getters
        isAuthenticated,
        userName,
        userEmail,
        family,
        familyRole,
        isAdmin,
        hasFamily,

        // Actions
        setAuth,
        clearAuth,
        register,
        login,
        logout,
        fetchUser,
    };
});
