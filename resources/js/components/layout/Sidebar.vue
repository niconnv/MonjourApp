<!--
  ==========================================================================
  Sidebar — Navigasi Samping Kiri
  ==========================================================================

  Sidebar navigasi utama aplikasi MonjourApp.
  Terdapat menu-menu untuk mengakses halaman utama.

  BEHAVIOR:
  - Desktop: fixed di kiri, bisa collapse ke mode icon-only (width 80px)
  - Mobile: tersembunyi, muncul sebagai overlay dari kiri
  - Collapse toggle: tombol panah di bagian bawah sidebar (desktop only)

  PROPS:
  - collapsed (boolean) : apakah sidebar dalam mode collapse (icon only)
  - mobileOpen (boolean) : apakah sidebar overlay terbuka (mobile)

  EVENTS:
  - toggle-collapse : saat tombol collapse diklik
  - close-mobile    : saat item menu diklik (tutup sidebar di mobile)
-->

<template>
  <!-- Sidebar container -->
  <aside
    class="fixed top-0 left-0 z-40 h-screen transition-all duration-300 bg-white dark:bg-surface-900 border-r border-surface-200 dark:border-surface-700"
    :class="[
      collapsed ? 'w-20' : 'w-64',
      mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
    ]"
  >
    <div class="flex flex-col h-full">
      <!-- Brand / Logo -->
      <div class="flex items-center h-16 px-4 border-b border-surface-200 dark:border-surface-700">
        <div class="flex items-center gap-3 overflow-hidden">
          <!-- Ikon logo -->
          <div class="flex-shrink-0 w-10 h-10 bg-primary-500 rounded-xl flex items-center justify-center">
            <i class="pi pi-wallet text-white text-lg" />
          </div>
          <!-- Nama aplikasi (tersembunyi saat collapsed) -->
          <span
            v-show="!collapsed"
            class="text-lg font-bold text-surface-800 dark:text-surface-100 whitespace-nowrap"
          >
            MonjourApp
          </span>
        </div>
      </div>

      <!-- Menu navigasi -->
      <nav class="flex-1 overflow-y-auto py-4 px-3">
        <ul class="space-y-1">
          <li v-for="item in menuItems" :key="item.name">
            <router-link
              :to="item.to"
              @click="$emit('close-mobile')"
              class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-surface-600 dark:text-surface-400 hover:bg-surface-100 dark:hover:bg-surface-800 transition-colors"
              :class="{
                'justify-center': collapsed,
                '!bg-primary-50 dark:!bg-primary-900 !text-primary-600 dark:!text-primary-400 font-medium':
                  $route.name === item.name
              }"
            >
              <i :class="item.icon" class="text-lg flex-shrink-0" />
              <span v-show="!collapsed" class="whitespace-nowrap">
                {{ item.label }}
              </span>
            </router-link>
          </li>
        </ul>
      </nav>

      <!-- Tombol collapse (hanya tampil di desktop) -->
      <div class="hidden lg:block border-t border-surface-200 dark:border-surface-700 p-3">
        <button
          @click="$emit('toggle-collapse')"
          class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-surface-500 dark:text-surface-400 hover:bg-surface-100 dark:hover:bg-surface-800 transition-colors"
        >
          <i :class="collapsed ? 'pi pi-angle-right' : 'pi pi-angle-left'" />
          <span v-show="!collapsed" class="text-sm">Perkecil</span>
        </button>
      </div>
    </div>
  </aside>
</template>

<script setup>
/**
 * Menu items sidebar.
 * Setiap item memiliki:
 * - name  : nama route (harus cocok dengan name di router/index.js)
 * - to    : path URL
 * - icon  : class ikon PrimeIcons
 * - label : teks yang ditampilkan
 */
const menuItems = [
    { name: 'dashboard',      to: '/dashboard',      icon: 'pi pi-home',         label: 'Dashboard' },
    { name: 'wallets',        to: '/wallets',        icon: 'pi pi-wallet',       label: 'Dompet' },
    { name: 'transactions',   to: '/transactions',   icon: 'pi pi-arrow-right-arrow-left', label: 'Transaksi' },
    { name: 'recurring',      to: '/recurring',      icon: 'pi pi-sync',         label: 'Berulang' },
    { name: 'bill-reminders', to: '/bill-reminders', icon: 'pi pi-bell',         label: 'Tagihan' },
    { name: 'family',         to: '/family',         icon: 'pi pi-users',        label: 'Keluarga' },
    { name: 'reports',        to: '/reports',        icon: 'pi pi-chart-bar',    label: 'Laporan' },
    { name: 'activity-log',   to: '/activity-log',   icon: 'pi pi-history',      label: 'Riwayat' },
    { name: 'trash',          to: '/trash',          icon: 'pi pi-trash',        label: 'Sampah' },
    { name: 'settings',       to: '/settings',       icon: 'pi pi-cog',          label: 'Pengaturan' },
];

// Props dari DashboardLayout
defineProps({
    collapsed: {
        type: Boolean,
        default: false,
    },
    mobileOpen: {
        type: Boolean,
        default: false,
    },
});

// Events yang di-emit ke DashboardLayout
defineEmits(['toggle-collapse', 'close-mobile']);
</script>
