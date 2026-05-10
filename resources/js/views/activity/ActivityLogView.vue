<!--
  ==========================================================================
  ActivityLogView — Riwayat Aktivitas Keluarga (Fase 10)
  ==========================================================================

  Daftar kronologis semua aktivitas anggota keluarga.
  Filter by action type dan member.
-->

<template>
  <div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-surface-800 dark:text-surface-100">
          <i class="pi pi-history mr-2" />Riwayat Aktivitas
        </h1>
        <p class="mt-1 text-surface-500 dark:text-surface-400">
          {{ pagination.total }} aktivitas tercatat
        </p>
      </div>

      <div class="flex items-center gap-3">
        <!-- Filter action -->
        <Select
          v-model="filter.action"
          :options="actionOptions"
          optionLabel="label"
          optionValue="value"
          placeholder="Semua Aksi"
          class="w-40"
          @change="onFilterChange"
        />

        <!-- Search -->
        <IconField>
          <InputIcon class="pi pi-search" />
          <InputText
            v-model="filter.search"
            placeholder="Cari..."
            class="w-44"
            @keyup.enter="onFilterChange"
          />
        </IconField>
      </div>
    </div>

    <!-- No Family -->
    <div v-if="noFamily" class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-12 text-center">
      <i class="pi pi-users text-4xl text-amber-500 mb-4" />
      <h3 class="text-lg font-semibold text-surface-700 dark:text-surface-200">Belum Punya Keluarga</h3>
    </div>

    <!-- Loading -->
    <div v-else-if="loading" class="space-y-3">
      <div v-for="i in 6" :key="i" class="bg-white dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-700 p-4 animate-pulse">
        <div class="flex items-start gap-3">
          <div class="w-8 h-8 bg-surface-200 dark:bg-surface-700 rounded-lg" />
          <div class="flex-1">
            <div class="h-4 bg-surface-200 dark:bg-surface-700 rounded w-3/4 mb-2" />
            <div class="h-3 bg-surface-200 dark:bg-surface-700 rounded w-1/2" />
          </div>
        </div>
      </div>
    </div>

    <template v-else>
      <!-- Empty State -->
      <div v-if="logs.length === 0" class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-12 text-center">
        <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-surface-100 dark:bg-surface-800 flex items-center justify-center">
          <i class="pi pi-history text-2xl text-surface-400" />
        </div>
        <h3 class="text-lg font-semibold text-surface-600 dark:text-surface-300">Belum ada aktivitas</h3>
        <p class="text-sm text-surface-400 mt-1">Riwayat aktivitas keluarga akan muncul di sini.</p>
      </div>

      <!-- Activity List -->
      <div v-else class="space-y-2">
        <div
          v-for="log in logs"
          :key="log.id"
          class="bg-white dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-700 p-4"
        >
          <div class="flex items-start gap-3">
            <!-- Action Icon -->
            <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 mt-0.5"
              :class="getActionStyle(log.action).bg">
              <i :class="[getActionStyle(log.action).icon, getActionStyle(log.action).color]" class="text-sm" />
            </div>

            <!-- Content -->
            <div class="flex-1 min-w-0">
              <div class="flex items-start justify-between gap-2">
                <p class="text-sm text-surface-800 dark:text-surface-100">
                  <span class="font-semibold">{{ log.user?.name || 'Sistem' }}</span>
                  <span class="text-surface-500 dark:text-surface-400"> · {{ log.description }}</span>
                </p>
                <span class="text-[10px] text-surface-400 whitespace-nowrap shrink-0">
                  {{ timeAgo(log.created_at) }}
                </span>
              </div>
              <div class="flex items-center gap-2 mt-1.5">
                <span class="text-[10px] px-1.5 py-0.5 rounded font-semibold uppercase tracking-wider"
                  :class="getActionStyle(log.action).badge">
                  {{ getActionLabel(log.action) }}
                </span>
                <span class="text-[10px] text-surface-400">
                  {{ getSubjectLabel(log.subject_type) }}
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
import InputText from 'primevue/inputtext';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';

import { activityLogApi } from '@/api/activityLog';

const toast = useToast();

const loading = ref(true);
const noFamily = ref(false);
const logs = ref([]);

const filter = reactive({
    action: null,
    search: '',
});

const pagination = reactive({
    current_page: 1,
    per_page: 20,
    total: 0,
    last_page: 1,
});

const actionOptions = [
    { label: 'Semua Aksi', value: null },
    { label: '➕ Dibuat', value: 'created' },
    { label: '✏️ Diubah', value: 'updated' },
    { label: '🗑️ Dihapus', value: 'deleted' },
    { label: '♻️ Dipulihkan', value: 'restored' },
];

onMounted(() => fetchLogs());

async function fetchLogs() {
    loading.value = true;
    try {
        const params = {
            page: pagination.current_page,
            per_page: pagination.per_page,
        };
        if (filter.action) params.action = filter.action;
        if (filter.search) params.search = filter.search;

        const { data } = await activityLogApi.index(params);
        logs.value = data.data || [];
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
        toast.add({ severity: 'error', summary: 'Gagal', detail: 'Tidak dapat memuat riwayat.', life: 3000 });
    } finally {
        loading.value = false;
    }
}

function onFilterChange() {
    pagination.current_page = 1;
    fetchLogs();
}

function goToPage(page) {
    pagination.current_page = page;
    fetchLogs();
}

// ==================== HELPERS ====================

function getActionStyle(action) {
    switch (action) {
        case 'created':
            return { icon: 'pi pi-plus', color: 'text-emerald-500', bg: 'bg-emerald-50 dark:bg-emerald-500/10', badge: 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' };
        case 'updated':
            return { icon: 'pi pi-pencil', color: 'text-blue-500', bg: 'bg-blue-50 dark:bg-blue-500/10', badge: 'bg-blue-50 dark:bg-blue-500/10 text-blue-600 dark:text-blue-400' };
        case 'deleted':
            return { icon: 'pi pi-trash', color: 'text-rose-500', bg: 'bg-rose-50 dark:bg-rose-500/10', badge: 'bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400' };
        case 'restored':
            return { icon: 'pi pi-replay', color: 'text-teal-500', bg: 'bg-teal-50 dark:bg-teal-500/10', badge: 'bg-teal-50 dark:bg-teal-500/10 text-teal-600 dark:text-teal-400' };
        default:
            return { icon: 'pi pi-info-circle', color: 'text-surface-400', bg: 'bg-surface-100 dark:bg-surface-800', badge: 'bg-surface-100 dark:bg-surface-800 text-surface-500' };
    }
}

function getActionLabel(action) {
    switch (action) {
        case 'created': return 'Dibuat';
        case 'updated': return 'Diubah';
        case 'deleted': return 'Dihapus';
        case 'restored': return 'Dipulihkan';
        default: return action;
    }
}

function getSubjectLabel(subjectType) {
    if (!subjectType) return '';
    const map = {
        'App\\Models\\Transaction': 'Transaksi',
        'App\\Models\\Wallet': 'Dompet',
        'App\\Models\\RecurringTransaction': 'Transaksi Berulang',
        'App\\Models\\BillReminder': 'Pengingat Tagihan',
    };
    return map[subjectType] || subjectType.split('\\').pop();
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
    return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}
</script>
