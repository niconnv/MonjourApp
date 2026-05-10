/**
 * ==========================================================================
 * Notification API Service
 * ==========================================================================
 *
 * Komunikasi dengan endpoint notifikasi backend.
 */

import api from "./index";

export const notificationApi = {
    /**
     * Daftar notifikasi (paginated).
     * @param {Object} params - { filter: 'unread', per_page, page }
     */
    index(params = {}) {
        return api.get("/notifications", { params });
    },

    /**
     * Jumlah notifikasi belum dibaca.
     */
    unreadCount() {
        return api.get("/notifications/unread-count");
    },

    /**
     * Tandai 1 notifikasi sudah dibaca.
     * @param {string} id
     */
    markAsRead(id) {
        return api.post(`/notifications/${id}/read`);
    },

    /**
     * Tandai semua notifikasi sudah dibaca.
     */
    markAllAsRead() {
        return api.post("/notifications/read-all");
    },

    /**
     * Generate notifikasi budget alert secara manual.
     */
    generate() {
        return api.post("/notifications/generate");
    },
};
