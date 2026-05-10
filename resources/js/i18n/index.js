/**
 * ==========================================================================
 * i18n Setup — Internasionalisasi FE (vue-i18n v11)
 * ==========================================================================
 *
 * Library: vue-i18n — library standar untuk translasi UI Vue.
 *
 * CARA PAKAI DI TEMPLATE:
 *   {{ $t('common.save') }}                 → "Simpan" / "Save"
 *   {{ $t('greeting', { name: 'Budi' }) }}  → placeholder
 *
 * CARA PAKAI DI SCRIPT:
 *   import { useI18n } from 'vue-i18n';
 *   const { t, locale } = useI18n();
 *   t('common.save');
 *
 * GANTI BAHASA:
 *   import i18n from '@/i18n';
 *   i18n.global.locale.value = 'en';
 *
 * DEFAULT:
 * - Bahasa awal diambil dari localStorage (kalau sudah pernah diganti),
 *   kalau tidak ada → fallback ke 'id'.
 */

import { createI18n } from 'vue-i18n';
import id from './locales/id.json';
import en from './locales/en.json';

// Ambil bahasa yang terakhir disimpan user (mis. setelah ganti di halaman profil)
const savedLocale = localStorage.getItem('app_locale') || 'id';

const i18n = createI18n({
    legacy: false,        // Pakai Composition API (bukan Options API lama)
    globalInjection: true, // Enable $t di semua template tanpa import manual
    locale: savedLocale,
    fallbackLocale: 'id',
    messages: { id, en },
});

export default i18n;
