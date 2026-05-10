/**
 * Trash API Service
 */

import api from "./index";

export const trashApi = {
    /** Daftar item di trash. */
    index(params = {}) {
        return api.get("/trash", { params });
    },

    /** Kosongkan trash (admin only). */
    empty() {
        return api.delete("/trash");
    },

    /** Purge item > 30 hari (admin only). */
    purgeExpired() {
        return api.delete("/trash/expired");
    },
};
