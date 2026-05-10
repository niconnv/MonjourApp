/**
 * ==========================================================================
 * Dashboard API Service
 * ==========================================================================
 *
 * Komunikasi dengan endpoint dashboard backend.
 * Satu endpoint efisien yang mengembalikan semua data dashboard sekaligus.
 */

import api from "./index";

export const dashboardApi = {
    /**
     * Ambil semua data dashboard: summary, wallets, charts, recent transactions, bills.
     *
     * @returns {Promise} Response dari GET /dashboard/summary
     */
    getSummary() {
        return api.get("/dashboard/summary");
    },
};
