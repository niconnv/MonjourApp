/**
 * ==========================================================================
 * Report API Service
 * ==========================================================================
 *
 * Komunikasi dengan endpoint laporan keuangan backend.
 */

import api from "./index";

export const reportApi = {
    /**
     * Ambil data laporan lengkap.
     *
     * @param {Object} params - { month, year, date_from, date_to }
     * @returns {Promise}
     */
    index(params = {}) {
        return api.get("/reports", { params });
    },

    /**
     * URL untuk download CSV (dipakai dengan window.open atau <a> tag).
     *
     * @param {Object} params - { month, year, date_from, date_to }
     * @returns {string}
     */
    getExportCsvUrl(params = {}) {
        const query = new URLSearchParams(params).toString();
        return `${api.defaults.baseURL}/reports/export-csv?${query}`;
    },

    /**
     * Download CSV langsung via axios (agar bisa kirim token di header).
     *
     * @param {Object} params - { month, year, date_from, date_to }
     * @returns {Promise}
     */
    exportCsv(params = {}) {
        return api.get("/reports/export-csv", {
            params,
            responseType: "blob",
        });
    },
};
