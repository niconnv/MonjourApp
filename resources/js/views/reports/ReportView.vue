<!--
  ==========================================================================
  ReportView — Laporan Keuangan (Fase 7)
  ==========================================================================

  Halaman laporan rekap keuangan keluarga dengan filter periode fleksibel.

  SECTIONS:
  1. Filter Bar — Bulan/tahun picker + date range custom
  2. Summary Cards — Total pemasukan, pengeluaran, selisih + vs periode lalu
  3. Budget vs Realisasi Table — Per wallet: budget, spent, %, progress bar
  4. Chart Row — Pie chart (expense/wallet) + Line chart (daily trend)
  5. Top 10 Pengeluaran — Daftar transaksi terbesar
  6. Export CSV — Download button

  AKSES:
  - Semua anggota keluarga bisa melihat laporan
-->

<template>
  <div class="space-y-6">

    <!-- ============================================================== -->
    <!-- HEADER + FILTER BAR                                            -->
    <!-- ============================================================== -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-surface-800 dark:text-surface-100">
          <i class="pi pi-chart-line mr-2" />Laporan Keuangan
        </h1>
        <p class="mt-1 text-surface-500 dark:text-surface-400">
          {{ data.period.label || 'Rekap keuangan keluarga' }}
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <!-- Month Picker -->
        <Select
          v-model="filters.month"
          :options="monthOptions"
          optionLabel="label"
          optionValue="value"
          placeholder="Bulan"
          class="w-36"
          @change="onFilterChange"
        />

        <!-- Year Picker -->
        <Select
          v-model="filters.year"
          :options="yearOptions"
          optionLabel="label"
          optionValue="value"
          placeholder="Tahun"
          class="w-28"
          @change="onFilterChange"
        />

        <!-- Export CSV -->
        <Button
          icon="pi pi-download"
          label="Export CSV"
          severity="secondary"
          outlined
          @click="downloadCsv"
          :loading="exporting"
        />
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- NO FAMILY STATE                                                -->
    <!-- ============================================================== -->
    <div
      v-if="noFamily"
      class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-12 text-center"
    >
      <i class="pi pi-users text-4xl text-amber-500 mb-4" />
      <h3 class="text-lg font-semibold text-surface-700 dark:text-surface-200 mb-1">Belum Punya Keluarga</h3>
      <p class="text-sm text-surface-400">Gabung/buat keluarga dulu untuk melihat laporan.</p>
    </div>

    <template v-else-if="!loading">

      <!-- ============================================================ -->
      <!-- SUMMARY CARDS (3)                                            -->
      <!-- ============================================================ -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Pemasukan -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 relative overflow-hidden">
          <div class="absolute top-0 right-0 w-20 h-20 -mr-6 -mt-6 rounded-full bg-emerald-500/5 dark:bg-emerald-500/10" />
          <div class="relative">
            <div class="flex items-center justify-between mb-2">
              <div class="flex items-center gap-2 text-emerald-600 dark:text-emerald-400">
                <i class="pi pi-arrow-down-left text-sm" />
                <span class="text-xs font-semibold uppercase tracking-wider">Pemasukan</span>
              </div>
              <span v-if="incomeChange !== null" class="text-[10px] px-1.5 py-0.5 rounded font-semibold"
                :class="incomeChange >= 0
                  ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                  : 'bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400'">
                {{ incomeChange >= 0 ? '↑' : '↓' }}{{ Math.abs(incomeChange) }}%
              </span>
            </div>
            <p class="text-2xl font-bold text-surface-800 dark:text-surface-100">
              {{ formatCurrency(data.summary.income) }}
            </p>
            <p class="text-xs text-surface-400 mt-1">{{ data.summary.transaction_count }} transaksi</p>
          </div>
        </div>

        <!-- Pengeluaran -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 relative overflow-hidden">
          <div class="absolute top-0 right-0 w-20 h-20 -mr-6 -mt-6 rounded-full bg-rose-500/5 dark:bg-rose-500/10" />
          <div class="relative">
            <div class="flex items-center justify-between mb-2">
              <div class="flex items-center gap-2 text-rose-600 dark:text-rose-400">
                <i class="pi pi-arrow-up-right text-sm" />
                <span class="text-xs font-semibold uppercase tracking-wider">Pengeluaran</span>
              </div>
              <span v-if="expenseChange !== null" class="text-[10px] px-1.5 py-0.5 rounded font-semibold"
                :class="expenseChange <= 0
                  ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                  : 'bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400'">
                {{ expenseChange >= 0 ? '↑' : '↓' }}{{ Math.abs(expenseChange) }}%
              </span>
            </div>
            <p class="text-2xl font-bold text-surface-800 dark:text-surface-100">
              {{ formatCurrency(data.summary.expense) }}
            </p>
          </div>
        </div>

        <!-- Selisih -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 relative overflow-hidden">
          <div class="absolute top-0 right-0 w-20 h-20 -mr-6 -mt-6 rounded-full"
            :class="data.summary.net >= 0 ? 'bg-teal-500/5 dark:bg-teal-500/10' : 'bg-amber-500/5 dark:bg-amber-500/10'" />
          <div class="relative">
            <div class="flex items-center gap-2 mb-2"
              :class="data.summary.net >= 0 ? 'text-teal-600 dark:text-teal-400' : 'text-amber-600 dark:text-amber-400'">
              <i :class="data.summary.net >= 0 ? 'pi pi-wallet' : 'pi pi-exclamation-triangle'" class="text-sm" />
              <span class="text-xs font-semibold uppercase tracking-wider">Selisih</span>
            </div>
            <p class="text-2xl font-bold"
              :class="data.summary.net >= 0 ? 'text-surface-800 dark:text-surface-100' : 'text-amber-600 dark:text-amber-400'">
              {{ formatCurrency(data.summary.net) }}
            </p>
            <p class="text-xs text-surface-400 mt-1">{{ data.summary.net >= 0 ? 'Surplus' : 'Defisit' }}</p>
          </div>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- BUDGET VS REALISASI TABLE                                    -->
      <!-- ============================================================ -->
      <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5">
        <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200 mb-4">
          <i class="pi pi-table text-xs mr-1" /> Budget vs Realisasi per Dompet
        </h3>

        <div v-if="data.wallet_breakdown.length === 0" class="text-center py-8 text-surface-400 text-sm">
          Belum ada data wallet.
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="text-left text-xs text-surface-500 dark:text-surface-400 uppercase tracking-wider border-b border-surface-100 dark:border-surface-800">
                <th class="pb-3 pr-4">Dompet</th>
                <th class="pb-3 pr-4 text-right">Budget</th>
                <th class="pb-3 pr-4 text-right">Pemasukan</th>
                <th class="pb-3 pr-4 text-right">Pengeluaran</th>
                <th class="pb-3 pr-4 text-right">Sisa</th>
                <th class="pb-3 w-52">Progress</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="w in data.wallet_breakdown"
                :key="w.id"
                class="border-b border-surface-50 dark:border-surface-800 last:border-0"
              >
                <td class="py-3 pr-4">
                  <div class="flex items-center gap-2">
                    <div class="w-7 h-7 rounded-md flex items-center justify-center"
                      :style="{ backgroundColor: (w.color || '#14b8a6') + '20' }">
                      <i :class="w.icon || 'pi pi-wallet'" class="text-xs" :style="{ color: w.color || '#14b8a6' }" />
                    </div>
                    <span class="font-medium text-surface-800 dark:text-surface-100">{{ w.name }}</span>
                    <span v-if="w.type === 'savings'" class="text-[9px] px-1 py-0.5 rounded bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 font-semibold">
                      Tabungan
                    </span>
                  </div>
                </td>
                <td class="py-3 pr-4 text-right text-surface-600 dark:text-surface-300">
                  {{ w.budget > 0 ? formatCurrency(w.budget) : '-' }}
                </td>
                <td class="py-3 pr-4 text-right text-emerald-600 dark:text-emerald-400">
                  {{ formatCurrency(w.income) }}
                </td>
                <td class="py-3 pr-4 text-right text-rose-600 dark:text-rose-400">
                  {{ formatCurrency(w.spent) }}
                </td>
                <td class="py-3 pr-4 text-right" :class="w.remaining >= 0 ? 'text-surface-600 dark:text-surface-300' : 'text-rose-600 dark:text-rose-400'">
                  {{ w.budget > 0 ? formatCurrency(w.remaining) : '-' }}
                </td>
                <td class="py-3">
                  <template v-if="w.budget > 0">
                    <div class="flex items-center gap-2">
                      <div class="flex-1 h-2 bg-surface-100 dark:bg-surface-800 rounded-full overflow-hidden">
                        <div class="h-full rounded-full transition-all"
                          :class="w.percentage >= 100 ? 'bg-rose-500'
                            : w.percentage >= 80 ? 'bg-amber-500'
                            : 'bg-emerald-500'"
                          :style="{ width: Math.min(w.percentage, 100) + '%' }" />
                      </div>
                      <span class="text-xs font-semibold w-10 text-right"
                        :class="w.percentage >= 100 ? 'text-rose-600 dark:text-rose-400'
                          : w.percentage >= 80 ? 'text-amber-600 dark:text-amber-400'
                          : 'text-emerald-600 dark:text-emerald-400'">
                        {{ w.percentage }}%
                      </span>
                    </div>
                  </template>
                  <span v-else class="text-xs text-surface-400">-</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- CHART ROW — Pie + Line                                       -->
      <!-- ============================================================ -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- Pie Chart: Pengeluaran per Wallet -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5">
          <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200 mb-4">
            <i class="pi pi-chart-pie text-xs mr-1" /> Komposisi Pengeluaran
          </h3>
          <div v-if="data.expense_by_wallet.length > 0" class="flex items-center justify-center" style="height: 280px;">
            <canvas ref="pieChartRef"></canvas>
          </div>
          <div v-else class="flex items-center justify-center h-52 text-surface-400 text-sm">
            Belum ada pengeluaran.
          </div>
        </div>

        <!-- Line Chart: Tren Harian -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5">
          <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200 mb-4">
            <i class="pi pi-chart-line text-xs mr-1" /> Tren Harian
          </h3>
          <div v-if="data.daily_trend.length > 0" style="height: 280px;">
            <canvas ref="lineChartRef"></canvas>
          </div>
          <div v-else class="flex items-center justify-center h-52 text-surface-400 text-sm">
            Belum ada data tren.
          </div>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- TOP 10 PENGELUARAN                                           -->
      <!-- ============================================================ -->
      <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5">
        <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200 mb-4">
          <i class="pi pi-sort-amount-down text-xs mr-1" /> 10 Pengeluaran Terbesar
        </h3>

        <div v-if="data.top_expenses.length === 0" class="text-center py-8 text-surface-400 text-sm">
          Belum ada pengeluaran.
        </div>

        <div v-else class="divide-y divide-surface-100 dark:divide-surface-800">
          <div
            v-for="(tx, index) in data.top_expenses"
            :key="tx.id"
            class="flex items-center gap-3 py-3 first:pt-0 last:pb-0"
          >
            <!-- Rank -->
            <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0 text-xs font-bold"
              :class="index < 3
                ? 'bg-amber-50 dark:bg-amber-500/10 text-amber-600 dark:text-amber-400'
                : 'bg-surface-100 dark:bg-surface-800 text-surface-500'">
              {{ index + 1 }}
            </div>

            <!-- Wallet icon -->
            <div class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
              :style="{ backgroundColor: (tx.wallet?.color || '#6b7280') + '20' }">
              <i :class="tx.wallet?.icon || 'pi pi-wallet'" class="text-xs" :style="{ color: tx.wallet?.color || '#6b7280' }" />
            </div>

            <!-- Detail -->
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-surface-800 dark:text-surface-100 truncate">{{ tx.description }}</p>
              <div class="flex items-center gap-2 text-xs text-surface-400">
                <span>{{ tx.wallet?.name }}</span>
                <span>•</span>
                <span>{{ formatDateShort(tx.transaction_date) }}</span>
                <span v-if="tx.user?.name">• {{ tx.user.name }}</span>
              </div>
            </div>

            <!-- Amount -->
            <p class="text-sm font-bold text-rose-600 dark:text-rose-400 shrink-0">
              -{{ formatCurrency(tx.amount) }}
            </p>
          </div>
        </div>
      </div>

    </template>

    <!-- ============================================================== -->
    <!-- LOADING STATE                                                  -->
    <!-- ============================================================== -->
    <template v-else>
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div v-for="i in 3" :key="i" class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 animate-pulse">
          <div class="h-4 bg-surface-200 dark:bg-surface-700 rounded w-1/2 mb-3" />
          <div class="h-8 bg-surface-200 dark:bg-surface-700 rounded w-3/4" />
        </div>
      </div>
      <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 animate-pulse h-48" />
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div v-for="i in 2" :key="i" class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 animate-pulse h-80" />
      </div>
    </template>

  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, nextTick } from 'vue';
import { useToast } from 'primevue/usetoast';
import Chart from 'chart.js/auto';

import Button from 'primevue/button';
import Select from 'primevue/select';

import { useAuthStore } from '@/stores/auth';
import { useFormatCurrency } from '@/composables/useFormatCurrency';
import { reportApi } from '@/api/report';

const authStore = useAuthStore();
const toast = useToast();
const { formatCurrency } = useFormatCurrency();

// ==================== STATE ====================

const loading = ref(true);
const noFamily = ref(false);
const exporting = ref(false);

const now = new Date();
const filters = reactive({
    month: now.getMonth() + 1,
    year: now.getFullYear(),
});

const data = ref({
    period: { from: '', to: '', label: '' },
    summary: { income: 0, expense: 0, net: 0, transaction_count: 0, prev_income: 0, prev_expense: 0 },
    wallet_breakdown: [],
    expense_by_wallet: [],
    daily_trend: [],
    top_expenses: [],
});

// Chart refs
const pieChartRef = ref(null);
const lineChartRef = ref(null);
let pieChartInstance = null;
let lineChartInstance = null;

// ==================== OPTIONS ====================

const monthOptions = [
    { label: 'Januari', value: 1 },
    { label: 'Februari', value: 2 },
    { label: 'Maret', value: 3 },
    { label: 'April', value: 4 },
    { label: 'Mei', value: 5 },
    { label: 'Juni', value: 6 },
    { label: 'Juli', value: 7 },
    { label: 'Agustus', value: 8 },
    { label: 'September', value: 9 },
    { label: 'Oktober', value: 10 },
    { label: 'November', value: 11 },
    { label: 'Desember', value: 12 },
];

const yearOptions = (() => {
    const opts = [];
    const currentYear = new Date().getFullYear();
    for (let y = currentYear; y >= currentYear - 5; y--) {
        opts.push({ label: String(y), value: y });
    }
    return opts;
})();

// ==================== COMPUTED ====================

const incomeChange = computed(() => {
    const prev = data.value.summary.prev_income;
    const curr = data.value.summary.income;
    if (prev === 0) return curr > 0 ? 100 : null;
    return Math.round(((curr - prev) / prev) * 100);
});

const expenseChange = computed(() => {
    const prev = data.value.summary.prev_expense;
    const curr = data.value.summary.expense;
    if (prev === 0) return curr > 0 ? 100 : null;
    return Math.round(((curr - prev) / prev) * 100);
});

// ==================== LIFECYCLE ====================

onMounted(() => fetchReport());

// ==================== METHODS ====================

async function fetchReport() {
    loading.value = true;
    try {
        const response = await reportApi.index({
            month: filters.month,
            year: filters.year,
        });
        data.value = response.data.data;
        noFamily.value = false;
    } catch (error) {
        if (error.response?.status === 403) {
            noFamily.value = true;
            return;
        }
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: 'Tidak dapat memuat data laporan.',
            life: 3000,
        });
    } finally {
        loading.value = false;
    }

    // PENTING: render chart HARUS setelah loading=false, karena canvas
    // berada di dalam <template v-else-if="!loading">. Sebelum loading=false,
    // canvas belum ada di DOM dan ref-nya null.
    if (!noFamily.value && data.value) {
        await nextTick();
        renderPieChart();
        renderLineChart();
    }
}

function onFilterChange() {
    fetchReport();
}

/**
 * Download CSV via blob (agar token dikirim di header).
 */
async function downloadCsv() {
    exporting.value = true;
    try {
        const response = await reportApi.exportCsv({
            month: filters.month,
            year: filters.year,
        });

        // Buat download link dari blob
        const url = window.URL.createObjectURL(new Blob([response.data]));
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `laporan_${filters.year}_${filters.month}.csv`);
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);

        toast.add({
            severity: 'success',
            summary: 'Berhasil',
            detail: 'File CSV berhasil diunduh.',
            life: 3000,
        });
    } catch {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: 'Tidak dapat mengunduh CSV.',
            life: 3000,
        });
    } finally {
        exporting.value = false;
    }
}

// ==================== CHARTS ====================

function renderPieChart() {
    if (!pieChartRef.value || data.value.expense_by_wallet.length === 0) return;
    if (pieChartInstance) pieChartInstance.destroy();

    const ctx = pieChartRef.value.getContext('2d');
    const items = data.value.expense_by_wallet;
    const isDark = document.documentElement.classList.contains('dark');

    pieChartInstance = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: items.map(i => i.name),
            datasets: [{
                data: items.map(i => parseFloat(i.total)),
                backgroundColor: items.map(i => i.color || '#6b7280'),
                borderWidth: 2,
                borderColor: isDark ? '#1e293b' : '#ffffff',
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 16, usePointStyle: true, pointStyleWidth: 10,
                        font: { size: 11 },
                        color: isDark ? '#94a3b8' : '#64748b',
                    },
                },
                tooltip: {
                    callbacks: {
                        label: (ctx) => {
                            const total = ctx.dataset.data.reduce((a, b) => a + b, 0);
                            const pct = total > 0 ? Math.round((ctx.parsed / total) * 100) : 0;
                            return ` ${ctx.label}: ${formatCurrency(ctx.parsed)} (${pct}%)`;
                        },
                    },
                },
            },
        },
    });
}

function renderLineChart() {
    if (!lineChartRef.value || data.value.daily_trend.length === 0) return;
    if (lineChartInstance) lineChartInstance.destroy();

    const ctx = lineChartRef.value.getContext('2d');
    const trend = data.value.daily_trend;
    const isDark = document.documentElement.classList.contains('dark');

    lineChartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: trend.map(t => t.date_label),
            datasets: [
                {
                    label: 'Pemasukan',
                    data: trend.map(t => t.income),
                    borderColor: isDark ? '#34d399' : '#10b981',
                    backgroundColor: isDark ? 'rgba(52,211,153,0.1)' : 'rgba(16,185,129,0.1)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                },
                {
                    label: 'Pengeluaran',
                    data: trend.map(t => t.expense),
                    borderColor: isDark ? '#fb7185' : '#f43f5e',
                    backgroundColor: isDark ? 'rgba(251,113,133,0.1)' : 'rgba(244,63,94,0.1)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 2,
                    pointHoverRadius: 5,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { intersect: false, mode: 'index' },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: isDark ? '#94a3b8' : '#64748b', font: { size: 10 }, maxTicksLimit: 15 },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: isDark ? 'rgba(148,163,184,0.1)' : 'rgba(0,0,0,0.05)' },
                    ticks: {
                        color: isDark ? '#94a3b8' : '#64748b',
                        font: { size: 10 },
                        callback: (v) => {
                            if (v >= 1_000_000) return (v / 1_000_000).toFixed(1) + ' jt';
                            if (v >= 1_000) return (v / 1_000).toFixed(0) + ' rb';
                            return v;
                        },
                    },
                },
            },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 16, usePointStyle: true, pointStyleWidth: 10,
                        font: { size: 11 },
                        color: isDark ? '#94a3b8' : '#64748b',
                    },
                },
                tooltip: {
                    callbacks: {
                        label: (ctx) => ` ${ctx.dataset.label}: ${formatCurrency(ctx.parsed.y)}`,
                    },
                },
            },
        },
    });
}

// ==================== HELPERS ====================

function formatDateShort(dateStr) {
    if (!dateStr) return '';
    const date = new Date(dateStr);
    return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}
</script>
