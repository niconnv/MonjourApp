<!--
  ==========================================================================
  TrashView — Tempat Sampah (Fase 10)
  ==========================================================================

  Menampilkan item yang sudah di-soft-delete (wallet + transaksi).
  Admin bisa mengosongkan trash.
-->

<template>
  <div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-surface-800 dark:text-surface-100">
          <i class="pi pi-trash mr-2" />Tempat Sampah
        </h1>
        <p class="mt-1 text-surface-500 dark:text-surface-400">
          {{ data.counts.total }} item · Otomatis dihapus setelah {{ data.retention_days }} hari
        </p>
      </div>

      <div class="flex items-center gap-3" v-if="isAdmin && data.counts.total > 0">
        <Button
          icon="pi pi-trash"
          label="Kosongkan Trash"
          severity="danger"
          outlined
          size="small"
          @click="emptyTrash"
          :loading="emptying"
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
      <div v-for="i in 4" :key="i" class="bg-white dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-700 p-4 animate-pulse">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 bg-surface-200 dark:bg-surface-700 rounded-lg" />
          <div class="flex-1">
            <div class="h-4 bg-surface-200 dark:bg-surface-700 rounded w-1/2 mb-2" />
            <div class="h-3 bg-surface-200 dark:bg-surface-700 rounded w-1/3" />
          </div>
        </div>
      </div>
    </div>

    <template v-else>
      <!-- Empty State -->
      <div v-if="data.counts.total === 0" class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-12 text-center">
        <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-surface-100 dark:bg-surface-800 flex items-center justify-center">
          <i class="pi pi-check-circle text-2xl text-emerald-500" />
        </div>
        <h3 class="text-lg font-semibold text-surface-600 dark:text-surface-300">Tempat sampah kosong</h3>
        <p class="text-sm text-surface-400 mt-1">Tidak ada item yang dihapus.</p>
      </div>

      <!-- Wallets Section -->
      <div v-if="data.wallets && data.wallets.length > 0" class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5">
        <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200 mb-4 flex items-center gap-2">
          <i class="pi pi-wallet text-xs" /> Dompet ({{ data.counts.wallets }})
        </h3>
        <div class="divide-y divide-surface-100 dark:divide-surface-800">
          <div v-for="wallet in data.wallets" :key="wallet.id" class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
            <div class="w-10 h-10 rounded-lg flex items-center justify-center"
              :style="{ backgroundColor: (wallet.color || '#6b7280') + '20' }">
              <i :class="wallet.icon || 'pi pi-wallet'" :style="{ color: wallet.color || '#6b7280' }" />
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-surface-800 dark:text-surface-100">{{ wallet.name }}</p>
              <p class="text-xs text-surface-400">
                Dihapus {{ formatDate(wallet.deleted_at) }}
              </p>
            </div>
            <span class="text-[10px] px-1.5 py-0.5 rounded bg-rose-50 dark:bg-rose-500/10 text-rose-500 font-semibold">
              {{ wallet.type }}
            </span>
          </div>
        </div>
      </div>

      <!-- Transactions Section -->
      <div v-if="data.transactions && data.transactions.length > 0" class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5">
        <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200 mb-4 flex items-center gap-2">
          <i class="pi pi-receipt text-xs" /> Transaksi ({{ data.counts.transactions }})
        </h3>
        <div class="divide-y divide-surface-100 dark:divide-surface-800">
          <div v-for="tx in data.transactions" :key="tx.id" class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
            <div class="w-10 h-10 rounded-lg flex items-center justify-center"
              :class="tx.type === 'income'
                ? 'bg-emerald-50 dark:bg-emerald-500/10'
                : 'bg-rose-50 dark:bg-rose-500/10'">
              <i :class="tx.type === 'income' ? 'pi pi-arrow-down-left text-emerald-500' : 'pi pi-arrow-up-right text-rose-500'" />
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-surface-800 dark:text-surface-100 truncate">{{ tx.description }}</p>
              <div class="flex items-center gap-2 text-xs text-surface-400">
                <span>{{ tx.wallet?.name }}</span>
                <span>•</span>
                <span>Dihapus {{ formatDate(tx.deleted_at) }}</span>
              </div>
            </div>
            <p class="text-sm font-bold shrink-0"
              :class="tx.type === 'income' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">
              {{ tx.type === 'income' ? '+' : '-' }}{{ formatCurrency(tx.amount) }}
            </p>
          </div>
        </div>
      </div>
    </template>

  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';

import Button from 'primevue/button';

import { useAuthStore } from '@/stores/auth';
import { useFormatCurrency } from '@/composables/useFormatCurrency';
import { trashApi } from '@/api/trash';

const toast = useToast();
const confirm = useConfirm();
const authStore = useAuthStore();
const { formatCurrency } = useFormatCurrency();

const loading = ref(true);
const noFamily = ref(false);
const emptying = ref(false);
const isAdmin = authStore.isAdmin;

const data = reactive({
    wallets: [],
    transactions: [],
    counts: { wallets: 0, transactions: 0, total: 0 },
    retention_days: 30,
});

onMounted(() => fetchTrash());

async function fetchTrash() {
    loading.value = true;
    try {
        const response = await trashApi.index();
        Object.assign(data, response.data.data);
        noFamily.value = false;
    } catch (error) {
        if (error.response?.status === 403) {
            noFamily.value = true;
            return;
        }
        toast.add({ severity: 'error', summary: 'Gagal', detail: 'Tidak dapat memuat data trash.', life: 3000 });
    } finally {
        loading.value = false;
    }
}

async function emptyTrash() {
    confirm.require({
        message: 'Semua item di trash akan dihapus permanen. Lanjutkan?',
        header: 'Kosongkan Trash',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: async () => {
            emptying.value = true;
            try {
                await trashApi.empty();
                data.wallets = [];
                data.transactions = [];
                data.counts = { wallets: 0, transactions: 0, total: 0 };
                toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Trash berhasil dikosongkan.', life: 3000 });
            } catch {
                toast.add({ severity: 'error', summary: 'Gagal', detail: 'Tidak dapat mengosongkan trash.', life: 3000 });
            } finally {
                emptying.value = false;
            }
        },
    });
}

function formatDate(dateStr) {
    if (!dateStr) return '';
    return new Date(dateStr).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}
</script>
