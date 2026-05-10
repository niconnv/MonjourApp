<!--
  ==========================================================================
  AuthLayout — Layout untuk Halaman Login & Register
  ==========================================================================

  Layout sederhana: card form di tengah layar dengan background gradient.
  Digunakan oleh LoginView dan RegisterView.

  STRUKTUR:
  ┌──────────────────────────────────────┐
  │                                      │
  │           ┌──────────────┐           │
  │           │  MonjourApp   │           │
  │           │              │           │
  │           │  [Form Area] │           │
  │           │              │           │
  │           └──────────────┘           │
  │                                      │
  └──────────────────────────────────────┘
-->

<template>
  <div class="flex items-center justify-center min-h-screen bg-surface-50 dark:bg-surface-950 px-4">
    <!-- Card container -->
    <div class="w-full max-w-md">
      <!-- Logo / Brand -->
      <div class="text-center mb-8">
        <h1 class="text-3xl font-bold text-primary-600 dark:text-primary-400">
          MonjourApp
        </h1>
        <p class="mt-2 text-surface-500 dark:text-surface-400">
          Money Journal — Catatan Keuangan Keluarga
        </p>
      </div>

      <!-- Card -->
      <div class="bg-white dark:bg-surface-900 rounded-2xl shadow-lg p-8 border border-surface-200 dark:border-surface-700">
        <!-- Konten halaman (LoginView / RegisterView) akan muncul di sini -->
        <router-view />
      </div>

      <!-- Dark mode toggle di pojok kanan bawah -->
      <div class="flex justify-center mt-6">
        <button
          @click="toggleDark()"
          class="flex items-center gap-2 text-sm text-surface-500 dark:text-surface-400 hover:text-surface-700 dark:hover:text-surface-200 transition-colors"
        >
          <i :class="isDark ? 'pi pi-sun' : 'pi pi-moon'" />
          {{ isDark ? 'Light Mode' : 'Dark Mode' }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useTheme } from '@/composables/useTheme';

const { isDark, toggleDark } = useTheme();
</script>
