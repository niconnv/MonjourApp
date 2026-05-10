/**
 * ==========================================================================
 * Bill Reminder API Service — Endpoint Pengingat Tagihan
 * ==========================================================================
 *
 * Fungsi-fungsi untuk berkomunikasi dengan API bill reminder:
 * - index   : Daftar semua reminder (+ filter)
 * - store   : Buat reminder baru (Admin)
 * - show    : Detail satu reminder
 * - update  : Update reminder (Admin)
 * - destroy : Hapus reminder (Admin)
 * - toggle  : Aktif/nonaktif reminder (Admin)
 *
 * CONTOH PEMAKAIAN:
 * ```js
 * import { billReminderApi } from '@/api/billReminder';
 *
 * // Ambil semua reminder aktif
 * const { data } = await billReminderApi.index({ is_active: 1 });
 *
 * // Buat reminder baru
 * await billReminderApi.store({
 *   name: 'Listrik PLN', amount: 350000,
 *   due_day: 20, remind_days_before: 3
 * });
 * ```
 */

import api from "./index";

export const billReminderApi = {
    /**
     * Ambil daftar bill reminder keluarga.
     * GET /api/v1/bill-reminders
     *
     * @param {object} params - Query parameters (opsional):
     *   - is_active: 1 | 0
     *   - wallet_id: UUID
     *   - sort: 'name' | 'due_day' | 'amount' | 'created_at'
     *   - order: 'asc' | 'desc'
     */
    index(params = {}) {
        return api.get("/bill-reminders", { params });
    },

    /**
     * Buat bill reminder baru (Admin only).
     * POST /api/v1/bill-reminders
     *
     * @param {object} data - { name, amount?, due_day, remind_days_before?, wallet_id? }
     */
    store(data) {
        return api.post("/bill-reminders", data);
    },

    /**
     * Ambil detail satu bill reminder.
     * GET /api/v1/bill-reminders/{id}
     */
    show(id) {
        return api.get(`/bill-reminders/${id}`);
    },

    /**
     * Update bill reminder (Admin only).
     * PUT /api/v1/bill-reminders/{id}
     */
    update(id, data) {
        return api.put(`/bill-reminders/${id}`, data);
    },

    /**
     * Hapus bill reminder (Admin only).
     * DELETE /api/v1/bill-reminders/{id}
     */
    destroy(id) {
        return api.delete(`/bill-reminders/${id}`);
    },

    /**
     * Toggle aktif/nonaktif reminder (Admin only).
     * PATCH /api/v1/bill-reminders/{id}/toggle
     */
    toggle(id) {
        return api.patch(`/bill-reminders/${id}/toggle`);
    },
};
