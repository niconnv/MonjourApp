import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * ==========================================================================
 * Tailwind CSS Config — MonjourApp
 * ==========================================================================
 *
 * PENTING — BRIDGE PRIMEVUE ↔ TAILWIND:
 * PrimeVue Aura theme menghasilkan CSS variables (--p-surface-50, --p-primary-500, dll).
 * Tapi Tailwind tidak tahu tentang variabel itu secara default.
 * Kita harus mendefinisikan warna custom yang merujuk ke CSS variables PrimeVue,
 * agar class seperti bg-surface-50, text-primary-600 berfungsi di Tailwind.
 *
 * Hasilnya: satu sumber kebenaran (PrimeVue theme) untuk SEMUA warna —
 * baik di komponen PrimeVue maupun di class Tailwind custom kita.
 */

/** @type {import('tailwindcss').Config} */
export default {
    // darkMode 'class' = dark mode diaktifkan dengan menambahkan class 'dark' di <html>
    // Ini sinkron dengan PrimeVue Aura theme yang juga pakai class 'dark'
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        // Scan file Vue agar Tailwind class di dalam .vue terdeteksi
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'Figtree', ...defaultTheme.fontFamily.sans],
            },

            /**
             * Warna custom yang di-bridge dari PrimeVue CSS variables.
             * PrimeVue Aura menghasilkan variabel seperti --p-surface-50, --p-primary-500.
             * Di sini kita buat Tailwind mengenali warna-warna itu.
             *
             * Contoh hasil:
             * - bg-surface-50  → background-color: var(--p-surface-50)
             * - text-primary-600 → color: var(--p-primary-600)
             * - border-surface-200 → border-color: var(--p-surface-200)
             *
             * Dark mode otomatis berubah karena PrimeVue mengubah nilai
             * CSS variables saat class 'dark' aktif di <html>.
             */
            colors: {
                // Surface: warna netral untuk background, border, teks
                // PrimeVue Aura otomatis mengubah nilai ini saat dark mode
                surface: {
                    0: 'var(--p-surface-0)',
                    50: 'var(--p-surface-50)',
                    100: 'var(--p-surface-100)',
                    200: 'var(--p-surface-200)',
                    300: 'var(--p-surface-300)',
                    400: 'var(--p-surface-400)',
                    500: 'var(--p-surface-500)',
                    600: 'var(--p-surface-600)',
                    700: 'var(--p-surface-700)',
                    800: 'var(--p-surface-800)',
                    900: 'var(--p-surface-900)',
                    950: 'var(--p-surface-950)',
                },
                // Primary: warna aksen utama (tombol, link, highlight)
                primary: {
                    50: 'var(--p-primary-50)',
                    100: 'var(--p-primary-100)',
                    200: 'var(--p-primary-200)',
                    300: 'var(--p-primary-300)',
                    400: 'var(--p-primary-400)',
                    500: 'var(--p-primary-500)',
                    600: 'var(--p-primary-600)',
                    700: 'var(--p-primary-700)',
                    800: 'var(--p-primary-800)',
                    900: 'var(--p-primary-900)',
                    950: 'var(--p-primary-950)',
                },
            },
        },
    },

    plugins: [forms],
};
