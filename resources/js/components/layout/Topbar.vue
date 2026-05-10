<!--
  ==========================================================================
  Topbar — Navigasi Bar Atas
  ==========================================================================

  Bar horizontal di bagian atas halaman dashboard.
  Berisi:
  - Tombol hamburger (buka sidebar di mobile)
  - Judul halaman saat ini
  - Toggle dark mode
  - Info user + tombol logout

  EVENTS:
  - toggle-sidebar : saat hamburger diklik (buka/tutup sidebar mobile)
-->

<template>
  <header
    class="sticky top-0 z-20 h-16 bg-white dark:bg-surface-900 border-b border-surface-200 dark:border-surface-700 flex items-center justify-between px-4 lg:px-6"
  >
    <!-- Kiri: hamburger + judul halaman -->
    <div class="flex items-center gap-3">
      <!-- Hamburger menu (mobile only) -->
      <button
        @click="$emit('toggle-sidebar')"
        class="lg:hidden p-2 rounded-lg text-surface-600 dark:text-surface-400 hover:bg-surface-100 dark:hover:bg-surface-800 transition-colors"
      >
        <i class="pi pi-bars text-lg" />
      </button>

      <!-- Judul halaman dari route meta -->
      <h2 class="text-lg font-semibold text-surface-800 dark:text-surface-100">
        {{ currentTitle }}
      </h2>
    </div>

    <!-- Kanan: dark mode toggle + user menu -->
    <div class="flex items-center gap-2">
      <!-- Dark mode toggle -->
      <button
        @click="toggleDark()"
        class="p-2 rounded-lg text-surface-600 dark:text-surface-400 hover:bg-surface-100 dark:hover:bg-surface-800 transition-colors"
        :title="isDark ? 'Ganti ke Light Mode' : 'Ganti ke Dark Mode'"
      >
        <i :class="isDark ? 'pi pi-sun' : 'pi pi-moon'" class="text-lg" />
      </button>

      <!-- Notification bell -->
      <NotificationBell />

      <!-- Divider -->
      <div class="w-px h-6 bg-surface-200 dark:bg-surface-700 mx-1" />

      <!-- User info + logout -->
      <div class="flex items-center gap-3">
        <!-- Avatar & nama user (klik untuk ke profil) -->
        <router-link to="/profile" class="hidden sm:flex items-center gap-2 hover:opacity-80 transition-opacity">
          <div class="w-8 h-8 rounded-full overflow-hidden flex items-center justify-center"
            :class="userAvatar ? '' : 'bg-primary-100 dark:bg-primary-500/20'">
            <img v-if="userAvatar" :src="userAvatar" alt="Avatar" class="w-full h-full object-cover" />
            <i v-else class="pi pi-user text-primary-600 dark:text-primary-400 text-sm" />
          </div>
          <span class="text-sm font-medium text-surface-700 dark:text-surface-300 max-w-[120px] truncate">
            {{ userName }}
          </span>
        </router-link>

        <!-- Tombol logout -->
        <button
          @click="handleLogout"
          class="p-2 rounded-lg text-surface-600 dark:text-surface-400 hover:bg-red-50 dark:hover:bg-red-500/10 hover:text-red-600 dark:hover:text-red-400 transition-colors"
          title="Logout"
        >
          <i class="pi pi-sign-out text-lg" />
        </button>
      </div>
    </div>
  </header>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import { useAuthStore } from '@/stores/auth';
import { useTheme } from '@/composables/useTheme';
import NotificationBell from '@/components/notification/NotificationBell.vue';

defineEmits(['toggle-sidebar']);

const route = useRoute();
const authStore = useAuthStore();
const { isDark, toggleDark } = useTheme();

/** Judul halaman dari meta route saat ini */
const currentTitle = computed(() => route.meta.title || 'MonjourApp');

/** Nama user yang sedang login */
const userName = computed(() => authStore.userName || 'User');

/** URL avatar user (dari storage Laravel) */
const userAvatar = computed(() => {
    if (!authStore.user?.avatar) return null;
    return `/storage/${authStore.user.avatar}`;
});

/** Handle logout — panggil auth store */
async function handleLogout() {
    await authStore.logout();
}
</script>
