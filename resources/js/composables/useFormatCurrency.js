/**
 * ==========================================================================
 * useFormatCurrency Composable — Format Angka ke Mata Uang Rupiah
 * ==========================================================================
 *
 * Composable untuk memformat angka menjadi format Rupiah Indonesia.
 * Menggunakan Intl.NumberFormat bawaan JavaScript (tanpa library tambahan).
 *
 * CONTOH OUTPUT:
 * - formatCurrency(50000)     → "Rp 50.000"
 * - formatCurrency(1500000)   → "Rp 1.500.000"
 * - formatCurrency(0)         → "Rp 0"
 * - formatCurrency(-25000)    → "-Rp 25.000"
 * - formatShort(1500000)      → "Rp 1,5jt"
 * - formatShort(500000)       → "Rp 500rb"
 *
 * CONTOH PEMAKAIAN DI KOMPONEN:
 * ```vue
 * <script setup>
 * import { useFormatCurrency } from '@/composables/useFormatCurrency';
 * const { formatCurrency, formatShort } = useFormatCurrency();
 * </script>
 *
 * <template>
 *   <p>Total: {{ formatCurrency(transaction.amount) }}</p>
 * </template>
 * ```
 */

export function useFormatCurrency() {
    /**
     * Formatter Intl bawaan JavaScript.
     * Locale 'id-ID' menghasilkan format Indonesia:
     * - Pemisah ribuan: titik (.)
     * - Pemisah desimal: koma (,)
     * - Simbol mata uang: Rp
     */
    const formatter = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0, // Tidak tampilkan desimal (Rp 50.000, bukan Rp 50.000,00)
        maximumFractionDigits: 0,
    });

    /**
     * Format angka ke Rupiah lengkap.
     * @param {number} amount - Jumlah uang
     * @returns {string} Format Rupiah (contoh: "Rp 50.000")
     */
    function formatCurrency(amount) {
        if (amount == null || isNaN(amount)) return 'Rp 0';
        return formatter.format(amount);
    }

    /**
     * Format angka ke Rupiah singkat (untuk dashboard/chart).
     * @param {number} amount - Jumlah uang
     * @returns {string} Format singkat (contoh: "Rp 1,5jt", "Rp 500rb")
     */
    function formatShort(amount) {
        if (amount == null || isNaN(amount)) return 'Rp 0';

        const abs = Math.abs(amount);
        const sign = amount < 0 ? '-' : '';

        if (abs >= 1_000_000_000) {
            // Miliaran → "M" (Rp 1,2M)
            return `${sign}Rp ${(abs / 1_000_000_000).toFixed(1).replace('.0', '')}M`;
        }
        if (abs >= 1_000_000) {
            // Jutaan → "jt" (Rp 1,5jt)
            return `${sign}Rp ${(abs / 1_000_000).toFixed(1).replace('.0', '')}jt`;
        }
        if (abs >= 1_000) {
            // Ribuan → "rb" (Rp 500rb)
            return `${sign}Rp ${(abs / 1_000).toFixed(1).replace('.0', '')}rb`;
        }

        // Di bawah seribu → tampilkan biasa
        return formatCurrency(amount);
    }

    return {
        formatCurrency,
        formatShort,
    };
}
