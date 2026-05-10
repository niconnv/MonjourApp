/**
 * ==========================================================================
 * MonjourApp — Vue 3 Entry Point
 * ==========================================================================
 *
 * File ini adalah titik masuk aplikasi Vue.
 * Di sini kita membuat instance Vue, mendaftarkan semua plugin,
 * dan me-mount aplikasi ke elemen #app di spa.blade.php.
 *
 * PLUGIN YANG DIGUNAKAN:
 * - Pinia         : State management (menyimpan data global: user, theme, dll)
 * - Vue Router    : Routing SPA (navigasi tanpa page reload)
 * - PrimeVue      : UI component library (90+ komponen dashboard-ready)
 * - ToastService  : Notifikasi toast (sukses/gagal muncul di pojok layar)
 * - ConfirmationService : Dialog konfirmasi ("Yakin hapus?")
 */

import { createApp } from 'vue';
import { createPinia } from 'pinia';
import PrimeVue from 'primevue/config';
import Aura from '@primevue/themes/aura';
import ToastService from 'primevue/toastservice';
import ConfirmationService from 'primevue/confirmationservice';
import Tooltip from 'primevue/tooltip';

import App from './App.vue';
import router from './router';
import i18n from './i18n'; // Vue I18n — translasi UI (id/en)

// CSS PrimeIcons — ikon bawaan PrimeVue (pi pi-check, pi pi-times, dll)
import 'primeicons/primeicons.css';

// Buat aplikasi Vue
const app = createApp(App);

// ==================== ERROR HANDLER ====================

/**
 * Global error handler — menangkap error yang tidak tertangani di komponen Vue.
 * Tanpa ini, jika ada error, Vue gagal render dan halaman jadi blank putih
 * tanpa pesan error apapun. Dengan handler ini, error di-log ke console
 * agar bisa di-debug dengan mudah.
 */
app.config.errorHandler = (err, instance, info) => {
    console.error('[MonjourApp Error]', err);
    console.error('Komponen:', instance);
    console.error('Info:', info);
};

// ==================== REGISTER PLUGINS ====================

// Pinia: state management (HARUS sebelum router agar store bisa diakses di navigation guard)
// Menyimpan data global yang bisa diakses dari komponen manapun
// Contoh: auth store (user yang login), theme store (dark/light mode)
app.use(createPinia());

// Vue I18n: translasi UI. Default bahasa diambil dari localStorage.
// Cara ganti: i18n.global.locale.value = 'en' (lihat App.vue — watcher ke user.locale)
app.use(i18n);

// Vue Router: routing SPA
// Menghubungkan URL dengan komponen Vue tanpa page reload
// Contoh: /login → LoginView.vue, /dashboard → DashboardView.vue
app.use(router);

// PrimeVue: UI component library
// Tema Aura sudah mendukung dark mode secara otomatis
// Cukup tambahkan class 'dark' di <html> dan semua komponen berubah
app.use(PrimeVue, {
    theme: {
        preset: Aura,
        options: {
            darkModeSelector: '.dark', // Sinkron dengan Tailwind darkMode: 'class'
        },
    },
});

// Toast: notifikasi kecil yang muncul di pojok layar
// Contoh: "Transaksi berhasil disimpan!" (hijau), "Gagal menghapus!" (merah)
app.use(ToastService);

// Confirmation: dialog konfirmasi sebelum aksi berbahaya
// Contoh: "Yakin ingin menghapus wallet ini?" [Ya] [Batal]
app.use(ConfirmationService);

// ==================== REGISTER DIRECTIVES ====================

/**
 * Tooltip directive — menampilkan tooltip kecil saat hover elemen.
 * Digunakan di berbagai komponen: v-tooltip.top="'Teks tooltip'"
 * HARUS didaftarkan global agar bisa dipakai di semua komponen.
 */
app.directive('tooltip', Tooltip);

// ==================== MOUNT ====================

// Mount Vue ke elemen <div id="app"> di spa.blade.php
// Setelah ini, Vue mengambil alih dan me-render semua halaman
app.mount('#app');
