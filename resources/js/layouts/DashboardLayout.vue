<!--
  ==========================================================================
  DashboardLayout — Layout Utama Setelah Login
  ==========================================================================

  Layout ERP-style dengan sidebar navigasi dan topbar.
  Semua halaman yang membutuhkan login menggunakan layout ini.

  STRUKTUR:
  ┌─────────────────────────────────────────────────┐
  │ Topbar: ☰ MonjourApp       🔔 🌙 👤 User ▾     │
  ├──────────┬──────────────────────────────────────┤
  │ Sidebar  │  Main Content                        │
  │          │                                      │
  │ Dashboard│  <router-view />                     │
  │ Dompet   │                                      │
  │ Transaksi│                                      │
  │ Keluarga │                                      │
  │ Laporan  │                                      │
  │          │                                      │
  └──────────┴──────────────────────────────────────┘

  RESPONSIVE:
  - Desktop (lg+): sidebar tetap terlihat, bisa collapse ke icon-only
  - Mobile (<lg): sidebar tersembunyi, muncul sebagai overlay saat hamburger diklik
-->

<template>
  <div class="min-h-screen bg-surface-50 dark:bg-surface-950">
    <!-- Sidebar -->
    <Sidebar
      :collapsed="sidebarCollapsed"
      :mobile-open="mobileSidebarOpen"
      @toggle-collapse="sidebarCollapsed = !sidebarCollapsed"
      @close-mobile="mobileSidebarOpen = false"
    />

    <!-- Overlay gelap saat sidebar mobile terbuka -->
    <div
      v-if="mobileSidebarOpen"
      class="fixed inset-0 bg-black/50 z-30 lg:hidden"
      @click="mobileSidebarOpen = false"
    />

    <!-- Main area (konten + topbar) -->
    <div
      class="transition-all duration-300"
      :class="sidebarCollapsed ? 'lg:ml-20' : 'lg:ml-64'"
    >
      <!-- Topbar -->
      <Topbar @toggle-sidebar="mobileSidebarOpen = !mobileSidebarOpen" />

      <!-- Konten halaman -->
      <main class="p-4 lg:p-6">
        <router-view />
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import Sidebar from '@/components/layout/Sidebar.vue';
import Topbar from '@/components/layout/Topbar.vue';

/**
 * State sidebar:
 * - sidebarCollapsed: apakah sidebar di-minimize (icon only) — untuk desktop
 * - mobileSidebarOpen: apakah sidebar overlay terbuka — untuk mobile
 */
const sidebarCollapsed = ref(false);
const mobileSidebarOpen = ref(false);
</script>
