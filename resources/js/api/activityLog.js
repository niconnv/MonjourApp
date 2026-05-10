/**
 * Activity Log API Service
 */

import api from "./index";

export const activityLogApi = {
    /** Daftar riwayat aktivitas (paginated). */
    index(params = {}) {
        return api.get("/activity-logs", { params });
    },
};
