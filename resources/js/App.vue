<!--
  ==========================================================================
  App.vue — Root Component (Komponen Paling Atas)
  ==========================================================================

  Ini adalah komponen pertama yang dimuat oleh Vue.
  Tugasnya:
  1. Menampilkan <router-view /> yang diisi Vue Router sesuai URL
  2. Toast notification global (muncul dari halaman manapun)
  3. ConfirmDialog global (dialog konfirmasi dari halaman manapun)
  4. Saat app dimuat (refresh), verifikasi token JWT masih valid
     dengan memanggil fetchUser() ke server
-->

<template>
  <!-- Toast notification (muncul di pojok kanan atas) -->
  <Toast position="top-right" />

  <!-- Dialog konfirmasi global -->
  <ConfirmDialog />

  <!-- Router view: di sini komponen halaman akan di-render -->
  <!-- Contoh: URL /login → LoginView, URL /dashboard → DashboardView -->
  <router-view />
</template>

<script setup>
import { onMounted, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import Toast from 'primevue/toast';
import ConfirmDialog from 'primevue/confirmdialog';
import { useAuthStore } from '@/stores/auth';

const authStore = useAuthStore();
const { locale } = useI18n();

/**
 * Terapkan preferensi theme ke <html>.
 * Tailwind darkMode: 'class' dan PrimeVue darkModeSelector: '.dark'
 * sama-sama bereaksi terhadap class 'dark' di elemen <html>.
 */
function applyTheme(theme) {
    const isDark = theme === 'dark';
    document.documentElement.classList.toggle('dark', isDark);
}

/**
 * Terapkan preferensi bahasa ke vue-i18n dan simpan ke localStorage
 * agar tetap konsisten setelah refresh (sebelum fetchUser() selesai).
 */
function applyLocale(newLocale) {
    if (!['id', 'en'].includes(newLocale)) return;
    locale.value = newLocale;
    localStorage.setItem('app_locale', newLocale);
}

// Watcher: setiap kali user.theme / user.locale berubah (setelah login atau
// setelah user klik "Simpan Perubahan" di halaman profil), apply ke UI.
watch(
    () => authStore.user?.theme,
    (theme) => theme && applyTheme(theme),
    { immediate: true },
);
watch(
    () => authStore.user?.locale,
    (loc) => loc && applyLocale(loc),
    { immediate: true },
);

/**
 * Saat app pertama kali dimuat (termasuk setelah refresh browser),
 * verifikasi token JWT masih valid dengan memanggil endpoint /auth/me.
 *
 * KENAPA PERLU?
 * - Setelah refresh, data user di localStorage mungkin sudah basi
 * - Token JWT mungkin sudah expired
 * - Data family mungkin sudah berubah (ada anggota baru, role berubah, dll)
 *
 * Jika token expired, fetchUser() akan menghapus token dan redirect ke login
 * (dihandle oleh Axios response interceptor di api/index.js).
 */
onMounted(() => {
    if (authStore.token) {
        authStore.fetchUser();
    }
});
</script>
