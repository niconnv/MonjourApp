<!--
  ==========================================================================
  NotFoundView — Halaman 404
  ==========================================================================
  Ditampilkan ketika user mengakses URL yang tidak ada.
-->

<template>
  <div class="flex items-center justify-center min-h-screen bg-surface-50 dark:bg-surface-950">
    <div class="text-center">
      <h1 class="text-6xl font-bold text-surface-300 dark:text-surface-600">404</h1>
      <p class="mt-4 text-xl text-surface-600 dark:text-surface-400">
        Halaman tidak ditemukan
      </p>
      <router-link
        to="/dashboard"
        class="inline-block mt-6 px-6 py-2 bg-primary-500 text-white rounded-lg hover:bg-primary-600 transition-colors"
      >
        Kembali ke Dashboard
      </router-link>
    </div>
  </div>
</template>
