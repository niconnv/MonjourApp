<!--
  ==========================================================================
  NotificationListView — Halaman Daftar Notifikasi (Fase 8)
  ==========================================================================

  Daftar notifikasi keluarga (paginated) dengan filter belum dibaca.
-->

<template>
  <div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-surface-800 dark:text-surface-100">
          <i class="pi pi-bell mr-2" />Notifikasi
        </h1>
        <p class="mt-1 text-surface-500 dark:text-surface-400">
          {{ pagination.total }} notifikasi
        </p>
      </div>

      <div class="flex items-center gap-3">
        <!-- Filter -->
        <Select
          v-model="filter"
          :options="filterOptions"
          optionLabel="label"
          optionValue="value"
          placeholder="Semua"
          class="w-40"
          @change="onFilterChange"
        />

        <!-- Mark all read -->
        <Button
          v-if="unreadCount > 0"
          icon="pi pi-check-circle"
          label="Tandai Semua Dibaca"
          severity="secondary"
          outlined
          size="small"
          @click="markAllRead"
        />
      </div>
    </div>

    <!-- No Family -->
    <div v-if="noFamily" class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-12 text-center">
      <i class="pi pi-users text-4xl text-amber-500 mb-4" />
      <h3 class="text-lg font-semibold text-surface-700 dark:text-surface-200">Belum Punya Keluarga</h3>
    </div>

    <!-- Loading -->
    <div v-else-if="loading" class="space-y-3">
      <div v-for="i in 5" :key="i" class="bg-white dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-700 p-4 animate-pulse">
        <div class="flex items-start gap-3">
          <div class="w-10 h-10 bg-surface-200 dark:bg-surface-700 rounded-lg" />
          <div class="flex-1">
            <div class="h-4 bg-surface-200 dark:bg-surface-700 rounded w-3/4 mb-2" />
            <div class="h-3 bg-surface-200 dark:bg-surface-700 rounded w-1/2" />
          </div>
        </div>
      </div>
    </div>

    <!-- Notification List -->
    <template v-else>
      <div v-if="notifications.length === 0" class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-12 text-center">
        <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-surface-100 dark:bg-surface-800 flex items-center justify-center">
          <i class="pi pi-bell-slash text-2xl text-surface-400" />
        </div>
        <h3 class="text-lg font-semibold text-surface-600 dark:text-surface-300">Tidak ada notifikasi</h3>
        <p class="text-sm text-surface-400 mt-1">
          {{ filter === 'unread' ? 'Semua notifikasi sudah dibaca.' : 'Belum ada notifikasi.' }}
        </p>
      </div>

      <div v-else class="space-y-2">
        <div
          v-for="notif in notifications"
          :key="notif.id"
          @click="onClickNotification(notif)"
          class="bg-white dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-700 p-4 hover:border-teal-300 dark:hover:border-teal-600 transition-colors cursor-pointer"
          :class="{ 'border-l-4 border-l-teal-500': !notif.read_at }"
        >
          <div class="flex items-start gap-3">
            <!-- Type Icon -->
            <div
              class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0"
              :class="getTypeStyle(notif.type).bg"
            >
              <i :class="[getTypeStyle(notif.type).icon, getTypeStyle(notif.type).color]" />
            </div>

            <!-- Content -->
            <div class="flex-1 min-w-0">
              <div class="flex items-start justify-between gap-2">
                <p class="text-sm text-surface-800 dark:text-surface-100"
                  :class="notif.read_at ? 'font-medium' : 'font-bold'">
                  {{ notif.title }}
                </p>
                <span class="text-[10px] text-surface-400 whitespace-nowrap shrink-0">
                  {{ timeAgo(notif.created_at) }}
                </span>
              </div>
              <p class="text-xs text-surface-500 dark:text-surface-400 mt-1">{{ notif.body }}</p>

              <!-- Type badge -->
              <div class="mt-2">
                <span class="text-[10px] px-1.5 py-0.5 rounded font-semibold uppercase tracking-wider"
                  :class="getTypeStyle(notif.type).badge">
                  {{ getTypeLabel(notif.type) }}
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div v-if="pagination.last_page > 1" class="flex items-center justify-center gap-2 pt-2">
        <Button
          icon="pi pi-chevron-left"
          text
          size="small"
          :disabled="pagination.current_page <= 1"
          @click="goToPage(pagination.current_page - 1)"
        />
        <span class="text-sm text-surface-500">
          {{ pagination.current_page }} / {{ pagination.last_page }}
        </span>
        <Button
          icon="pi pi-chevron-right"
          text
          size="small"
          :disabled="pagination.current_page >= pagination.last_page"
          @click="goToPage(pagination.current_page + 1)"
        />
      </div>
    </template>

  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import { useToast } from 'primevue/usetoast';

import Button from 'primevue/button';
import Select from 'primevue/select';

import { notificationApi } from '@/api/notification';

const toast = useToast();

// ==================== STATE ====================

const loading = ref(true);
const noFamily = ref(false);
const notifications = ref([]);
const unreadCount = ref(0);
const filter = ref(null);

const pagination = reactive({
    current_page: 1,
    per_page: 20,
    total: 0,
    last_page: 1,
});

const filterOptions = [
    { label: 'Semua', value: null },
    { label: 'Belum Dibaca', value: 'unread' },
];

// ==================== LIFECYCLE ====================

onMounted(() => {
    fetchNotifications();
    fetchUnreadCount();
});

// ==================== METHODS ====================

async function fetchNotifications() {
    loading.value = true;
    try {
        const params = {
            page: pagination.current_page,
            per_page: pagination.per_page,
        };
        if (filter.value) params.filter = filter.value;

        const { data } = await notificationApi.index(params);
        notifications.value = data.data || [];

        if (data.meta) {
            pagination.current_page = data.meta.current_page;
            pagination.total = data.meta.total;
            pagination.last_page = data.meta.last_page;
        }
        noFamily.value = false;
    } catch (error) {
        if (error.response?.status === 403) {
            noFamily.value = true;
            return;
        }
        toast.add({ severity: 'error', summary: 'Gagal', detail: 'Tidak dapat memuat notifikasi.', life: 3000 });
    } finally {
        loading.value = false;
    }
}

async function fetchUnreadCount() {
    try {
        const { data } = await notificationApi.unreadCount();
        unreadCount.value = data.data.count;
    } catch { /* ignore */ }
}

async function onClickNotification(notif) {
    if (!notif.read_at) {
        try {
            await notificationApi.markAsRead(notif.id);
            notif.read_at = new Date().toISOString();
            unreadCount.value = Math.max(0, unreadCount.value - 1);
        } catch { /* ignore */ }
    }
}

async function markAllRead() {
    try {
        await notificationApi.markAllAsRead();
        unreadCount.value = 0;
        notifications.value.forEach(n => { n.read_at = n.read_at || new Date().toISOString(); });
        toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Semua notifikasi ditandai dibaca.', life: 3000 });
    } catch {
        toast.add({ severity: 'error', summary: 'Gagal', detail: 'Tidak dapat menandai notifikasi.', life: 3000 });
    }
}

function onFilterChange() {
    pagination.current_page = 1;
    fetchNotifications();
}

function goToPage(page) {
    pagination.current_page = page;
    fetchNotifications();
}

// ==================== HELPERS ====================

function getTypeStyle(type) {
    switch (type) {
        case 'budget_alert':
            return { icon: 'pi pi-exclamation-triangle', color: 'text-amber-500', bg: 'bg-amber-50 dark:bg-amber-500/10', badge: 'bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400' };
        case 'bill_reminder':
            return { icon: 'pi pi-bell', color: 'text-blue-500', bg: 'bg-blue-50 dark:bg-blue-500/10', badge: 'bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400' };
        case 'monthly_summary':
            return { icon: 'pi pi-chart-bar', color: 'text-teal-500', bg: 'bg-teal-50 dark:bg-teal-500/10', badge: 'bg-teal-50 dark:bg-teal-500/10 text-teal-600 dark:text-teal-400' };
        default:
            return { icon: 'pi pi-info-circle', color: 'text-surface-400', bg: 'bg-surface-100 dark:bg-surface-800', badge: 'bg-surface-100 dark:bg-surface-800 text-surface-500' };
    }
}

function getTypeLabel(type) {
    switch (type) {
        case 'budget_alert': return 'Budget Alert';
        case 'bill_reminder': return 'Tagihan';
        case 'monthly_summary': return 'Rekap Bulanan';
        default: return 'Info';
    }
}

function timeAgo(dateStr) {
    if (!dateStr) return '';
    const now = new Date();
    const date = new Date(dateStr);
    const diff = Math.floor((now - date) / 1000);

    if (diff < 60) return 'Baru saja';
    if (diff < 3600) return `${Math.floor(diff / 60)}m lalu`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}j lalu`;
    if (diff < 604800) return `${Math.floor(diff / 86400)}h lalu`;
    return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}
</script>
