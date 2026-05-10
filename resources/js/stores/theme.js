/**
 * ==========================================================================
 * Theme Store — State Management untuk Dark/Light Mode
 * ==========================================================================
 *
 * Pinia store yang mengatur tema tampilan (dark mode / light mode).
 *
 * CARA KERJANYA:
 * 1. Gunakan @vueuse/core useDark() — otomatis baca preferensi sistem
 * 2. Simpan pilihan user di localStorage (key: 'vueuse-color-scheme')
 * 3. Tambah/hapus class 'dark' di <html> element
 * 4. PrimeVue Aura theme sudah dikonfigurasi untuk membaca class 'dark'
 *    (lihat darkModeSelector: '.dark' di app.js)
 * 5. Tailwind juga membaca class 'dark' (darkMode: 'class' di tailwind.config.js)
 *
 * Hasilnya: satu toggle mengubah SEMUA — Tailwind utilities DAN PrimeVue komponen.
 */

import { defineStore } from 'pinia';
import { useDark, useToggle } from '@vueuse/core';

export const useThemeStore = defineStore('theme', () => {
    /**
     * Reactive state: apakah sekarang dark mode?
     * useDark() secara otomatis:
     * - Cek localStorage untuk pilihan sebelumnya
     * - Jika belum ada, cek preferensi sistem (prefers-color-scheme: dark)
     * - Menambah/hapus class 'dark' di <html> saat berubah
     */
    const isDark = useDark();

    /**
     * Fungsi toggle: ganti dark ↔ light.
     * Cukup panggil toggleDark() tanpa argumen.
     */
    const toggleDark = useToggle(isDark);

    return {
        isDark,
        toggleDark,
    };
});
