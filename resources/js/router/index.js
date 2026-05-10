/**
 * ==========================================================================
 * Vue Router — Konfigurasi Routing SPA
 * ==========================================================================
 *
 * File ini mengatur semua rute (halaman) di aplikasi MonjourApp.
 * Vue Router bekerja di sisi client (browser), jadi perpindahan halaman
 * terjadi TANPA reload — cepat seperti aplikasi native.
 *
 * KONSEP PENTING:
 * - route.meta.requiresAuth = true  → halaman hanya bisa diakses jika sudah login
 * - route.meta.guest = true         → halaman hanya untuk yang BELUM login (login/register)
 * - Navigation Guard                → pengecekan otomatis sebelum masuk halaman
 *
 * LAYOUT SYSTEM:
 * - AuthLayout    → untuk halaman login & register (card di tengah layar)
 * - DashboardLayout → untuk halaman setelah login (sidebar + topbar + konten)
 */

import { createRouter, createWebHistory } from "vue-router";

// ==================== DEFINISI RUTE ====================

const routes = [
    // --------------------------------------------------
    // AUTH ROUTES (Layout: AuthLayout)
    // Halaman untuk user yang BELUM login
    // --------------------------------------------------
    {
        path: "/",
        component: () => import("@/layouts/AuthLayout.vue"),
        meta: { guest: true }, // Hanya bisa diakses jika belum login
        children: [
            {
                path: "",
                redirect: "/login", // Root URL langsung ke login
            },
            {
                path: "login",
                name: "login",
                component: () => import("@/views/auth/LoginView.vue"),
                meta: { title: "Login" },
            },
            {
                path: "register",
                name: "register",
                component: () => import("@/views/auth/RegisterView.vue"),
                meta: { title: "Daftar Akun" },
            },
        ],
    },

    // --------------------------------------------------
    // DASHBOARD ROUTES (Layout: DashboardLayout)
    // Halaman untuk user yang SUDAH login
    // --------------------------------------------------
    {
        path: "/dashboard",
        component: () => import("@/layouts/DashboardLayout.vue"),
        meta: { requiresAuth: true }, // Wajib login
        children: [
            {
                path: "",
                name: "dashboard",
                component: () => import("@/views/dashboard/DashboardView.vue"),
                meta: { title: "Dashboard" },
            },
        ],
    },

    // Wallets (Dompet/Kantong)
    {
        path: "/wallets",
        component: () => import("@/layouts/DashboardLayout.vue"),
        meta: { requiresAuth: true },
        children: [
            {
                path: "",
                name: "wallets",
                component: () => import("@/views/wallets/WalletListView.vue"),
                meta: { title: "Dompet" },
            },
        ],
    },

    // Transactions (Transaksi)
    {
        path: "/transactions",
        component: () => import("@/layouts/DashboardLayout.vue"),
        meta: { requiresAuth: true },
        children: [
            {
                path: "",
                name: "transactions",
                component: () =>
                    import("@/views/transactions/TransactionListView.vue"),
                meta: { title: "Transaksi" },
            },
        ],
    },

    // Recurring Transactions (Transaksi Berulang)
    {
        path: "/recurring",
        component: () => import("@/layouts/DashboardLayout.vue"),
        meta: { requiresAuth: true },
        children: [
            {
                path: "",
                name: "recurring",
                component: () =>
                    import("@/views/recurring/RecurringListView.vue"),
                meta: { title: "Transaksi Berulang" },
            },
        ],
    },

    // Bill Reminders (Pengingat Tagihan)
    {
        path: "/bill-reminders",
        component: () => import("@/layouts/DashboardLayout.vue"),
        meta: { requiresAuth: true },
        children: [
            {
                path: "",
                name: "bill-reminders",
                component: () =>
                    import("@/views/bills/BillReminderListView.vue"),
                meta: { title: "Pengingat Tagihan" },
            },
        ],
    },

    // Notifications (Notifikasi)
    {
        path: "/notifications",
        component: () => import("@/layouts/DashboardLayout.vue"),
        meta: { requiresAuth: true },
        children: [
            {
                path: "",
                name: "notifications",
                component: () =>
                    import("@/views/notifications/NotificationListView.vue"),
                meta: { title: "Notifikasi" },
            },
        ],
    },

    // Family (Keluarga)
    {
        path: "/family",
        component: () => import("@/layouts/DashboardLayout.vue"),
        meta: { requiresAuth: true },
        children: [
            {
                path: "",
                name: "family",
                component: () => import("@/views/family/FamilyView.vue"),
                meta: { title: "Keluarga" },
            },
        ],
    },

    // Reports (Laporan)
    {
        path: "/reports",
        component: () => import("@/layouts/DashboardLayout.vue"),
        meta: { requiresAuth: true },
        children: [
            {
                path: "",
                name: "reports",
                component: () => import("@/views/reports/ReportView.vue"),
                meta: { title: "Laporan" },
            },
        ],
    },

    // Settings (Pengaturan)
    {
        path: "/settings",
        component: () => import("@/layouts/DashboardLayout.vue"),
        meta: { requiresAuth: true },
        children: [
            {
                path: "",
                name: "settings",
                component: () => import("@/views/settings/SettingsView.vue"),
                meta: { title: "Pengaturan" },
            },
        ],
    },

    // Profile (Profil)
    {
        path: "/profile",
        component: () => import("@/layouts/DashboardLayout.vue"),
        meta: { requiresAuth: true },
        children: [
            {
                path: "",
                name: "profile",
                component: () => import("@/views/profile/ProfileView.vue"),
                meta: { title: "Profil Saya" },
            },
        ],
    },

    // Trash (Tempat Sampah)
    {
        path: "/trash",
        component: () => import("@/layouts/DashboardLayout.vue"),
        meta: { requiresAuth: true },
        children: [
            {
                path: "",
                name: "trash",
                component: () => import("@/views/trash/TrashView.vue"),
                meta: { title: "Tempat Sampah" },
            },
        ],
    },

    // Activity Log (Riwayat Aktivitas)
    {
        path: "/activity-log",
        component: () => import("@/layouts/DashboardLayout.vue"),
        meta: { requiresAuth: true },
        children: [
            {
                path: "",
                name: "activity-log",
                component: () => import("@/views/activity/ActivityLogView.vue"),
                meta: { title: "Riwayat Aktivitas" },
            },
        ],
    },

    // --------------------------------------------------
    // 404 — Halaman tidak ditemukan
    // --------------------------------------------------
    {
        path: "/:pathMatch(.*)*",
        name: "not-found",
        component: () => import("@/views/NotFoundView.vue"),
        meta: { title: "404 — Tidak Ditemukan" },
    },
];

// ==================== BUAT ROUTER ====================

const router = createRouter({
    /**
     * createWebHistory() menggunakan URL bersih tanpa hash (#).
     * Contoh: /dashboard, /wallets (bukan /#/dashboard)
     * Ini membutuhkan konfigurasi server (catch-all di web.php).
     */
    history: createWebHistory(),
    routes,
});

// ==================== NAVIGATION GUARD ====================

/**
 * beforeEach() dijalankan SEBELUM setiap perpindahan halaman.
 * Fungsinya seperti "satpam" yang mengecek izin akses.
 *
 * LOGIKA:
 * 1. Jika halaman butuh login (requiresAuth) tapi belum login → redirect ke /login
 * 2. Jika halaman untuk guest saja tapi sudah login → redirect ke /dashboard
 * 3. Selain itu → izinkan masuk
 */
router.beforeEach((to, from, next) => {
    // Cek apakah user punya token (artinya sudah login)
    const token = localStorage.getItem("auth_token");
    const isAuthenticated = !!token;

    // Cek meta dari rute tujuan (atau parent-nya)
    const requiresAuth = to.matched.some((record) => record.meta.requiresAuth);
    const isGuestRoute = to.matched.some((record) => record.meta.guest);

    if (requiresAuth && !isAuthenticated) {
        // Mau masuk halaman protected tapi belum login → ke login
        next({ name: "login" });
    } else if (isGuestRoute && isAuthenticated) {
        // Sudah login tapi mau ke halaman login/register → ke dashboard
        next({ name: "dashboard" });
    } else {
        // Semua OK, lanjut
        next();
    }
});

/**
 * afterEach() dijalankan SETELAH perpindahan halaman berhasil.
 * Di sini kita update judul tab browser sesuai halaman.
 */
router.afterEach((to) => {
    const title = to.meta.title || "MonjourApp";
    document.title = `${title} — MonjourApp`;
});

export default router;
