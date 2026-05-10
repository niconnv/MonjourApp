/**
 * ==========================================================================
 * useTheme Composable — Shortcut untuk Akses Theme Store
 * ==========================================================================
 *
 * Composable ini membungkus theme store agar lebih mudah dipakai di komponen.
 *
 * KENAPA BUAT COMPOSABLE TERPISAH?
 * - Di komponen cukup tulis: const { isDark, toggleDark } = useTheme()
 * - Tidak perlu import store + storeToRefs setiap kali
 * - Bisa ditambahkan logic tambahan nanti (misal: sinkronisasi ke server)
 *
 * CONTOH PEMAKAIAN DI KOMPONEN:
 * ```vue
 * <script setup>
 * import { useTheme } from '@/composables/useTheme';
 * const { isDark, toggleDark } = useTheme();
 * </script>
 *
 * <template>
 *   <button @click="toggleDark()">
 *     {{ isDark ? '🌙 Dark' : '☀️ Light' }}
 *   </button>
 * </template>
 * ```
 */

import { useThemeStore } from '@/stores/theme';
import { storeToRefs } from 'pinia';

export function useTheme() {
    const themeStore = useThemeStore();

    // storeToRefs() membuat isDark tetap reactive saat di-destructure
    // Tanpa storeToRefs, isDark akan kehilangan reactivity
    const { isDark } = storeToRefs(themeStore);

    return {
        /** Apakah sekarang dark mode? (reactive ref) */
        isDark,

        /** Toggle dark ↔ light mode */
        toggleDark: themeStore.toggleDark,
    };
}
