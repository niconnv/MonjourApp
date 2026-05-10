<!--
  ==========================================================================
  DashboardView — Halaman Utama Dashboard (Fase 6)
  ==========================================================================

  Halaman pertama yang dilihat setelah login. Menampilkan ringkasan
  keuangan keluarga secara real-time dari API /dashboard/summary.

  SECTION:
  1. Summary Cards — Total pemasukan, pengeluaran, selisih, dompet aktif
  2. Chart Row — Pie chart (expense/wallet) + Bar chart (trend 6 bulan)
  3. Wallet Overview — Semua wallet + progress bar budget
  4. Bottom Row — Transaksi terbaru + Tagihan mendatang + Budget alerts

  AKSES:
  - Semua anggota keluarga (admin/member/viewer) bisa melihat dashboard
-->

<template>
  <div class="space-y-6">

    <!-- ============================================================== -->
    <!-- HEADER                                                         -->
    <!-- ============================================================== -->
    <div>
      <h1 class="text-2xl font-bold text-surface-800 dark:text-surface-100">
        Selamat datang, {{ userName }}! 👋
      </h1>
      <p class="mt-1 text-surface-500 dark:text-surface-400">
        Berikut ringkasan keuangan keluarga kamu bulan ini.
      </p>
    </div>

    <!-- ============================================================== -->
    <!-- NO FAMILY STATE                                                -->
    <!-- ============================================================== -->
    <div
      v-if="noFamily"
      class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-12 text-center"
    >
      <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center">
        <i class="pi pi-users text-2xl text-amber-500" />
      </div>
      <h3 class="text-lg font-semibold text-surface-700 dark:text-surface-200 mb-1">
        Belum Punya Keluarga
      </h3>
      <p class="text-sm text-surface-500 dark:text-surface-400 mb-4">
        Gabung/buat keluarga dulu untuk melihat dashboard.
      </p>
      <Button
        icon="pi pi-users"
        label="Ke Halaman Keluarga"
        @click="$router.push({ name: 'family' })"
      />
    </div>

    <template v-else-if="!loading">

      <!-- ============================================================ -->
      <!-- SUMMARY CARDS (4)                                            -->
      <!-- ============================================================ -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card: Pemasukan -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 relative overflow-hidden">
          <div class="absolute top-0 right-0 w-24 h-24 -mr-8 -mt-8 rounded-full bg-emerald-500/5 dark:bg-emerald-500/10" />
          <div class="relative">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2 text-emerald-600 dark:text-emerald-400 mb-2">
                <i class="pi pi-arrow-down-left text-sm" />
                <span class="text-xs font-semibold uppercase tracking-wider">Pemasukan</span>
              </div>
              <span
                v-if="incomeChange !== null"
                class="text-[10px] px-1.5 py-0.5 rounded font-semibold"
                :class="incomeChange >= 0
                  ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                  : 'bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400'"
              >
                {{ incomeChange >= 0 ? '↑' : '↓' }}{{ Math.abs(incomeChange) }}%
              </span>
            </div>
            <p class="text-2xl font-bold text-surface-800 dark:text-surface-100">
              {{ formatCurrency(data.summary.income_this_month) }}
            </p>
            <p class="text-xs text-surface-400 mt-1">Bulan ini</p>
          </div>
        </div>

        <!-- Card: Pengeluaran -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 relative overflow-hidden">
          <div class="absolute top-0 right-0 w-24 h-24 -mr-8 -mt-8 rounded-full bg-rose-500/5 dark:bg-rose-500/10" />
          <div class="relative">
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-2 text-rose-600 dark:text-rose-400 mb-2">
                <i class="pi pi-arrow-up-right text-sm" />
                <span class="text-xs font-semibold uppercase tracking-wider">Pengeluaran</span>
              </div>
              <span
                v-if="expenseChange !== null"
                class="text-[10px] px-1.5 py-0.5 rounded font-semibold"
                :class="expenseChange <= 0
                  ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                  : 'bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400'"
              >
                {{ expenseChange >= 0 ? '↑' : '↓' }}{{ Math.abs(expenseChange) }}%
              </span>
            </div>
            <p class="text-2xl font-bold text-surface-800 dark:text-surface-100">
              {{ formatCurrency(data.summary.expense_this_month) }}
            </p>
            <p class="text-xs text-surface-400 mt-1">Bulan ini</p>
          </div>
        </div>

        <!-- Card: Selisih -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 relative overflow-hidden">
          <div
            class="absolute top-0 right-0 w-24 h-24 -mr-8 -mt-8 rounded-full"
            :class="data.summary.net_this_month >= 0 ? 'bg-teal-500/5 dark:bg-teal-500/10' : 'bg-amber-500/5 dark:bg-amber-500/10'"
          />
          <div class="relative">
            <div
              class="flex items-center gap-2 mb-2"
              :class="data.summary.net_this_month >= 0 ? 'text-teal-600 dark:text-teal-400' : 'text-amber-600 dark:text-amber-400'"
            >
              <i :class="data.summary.net_this_month >= 0 ? 'pi pi-wallet' : 'pi pi-exclamation-triangle'" class="text-sm" />
              <span class="text-xs font-semibold uppercase tracking-wider">Selisih</span>
            </div>
            <p
              class="text-2xl font-bold"
              :class="data.summary.net_this_month >= 0 ? 'text-surface-800 dark:text-surface-100' : 'text-amber-600 dark:text-amber-400'"
            >
              {{ formatCurrency(data.summary.net_this_month) }}
            </p>
            <p class="text-xs text-surface-400 mt-1">
              {{ data.summary.net_this_month >= 0 ? 'Surplus' : 'Defisit' }}
            </p>
          </div>
        </div>

        <!-- Card: Wallet Aktif -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 relative overflow-hidden">
          <div class="absolute top-0 right-0 w-24 h-24 -mr-8 -mt-8 rounded-full bg-violet-500/5 dark:bg-violet-500/10" />
          <div class="relative">
            <div class="flex items-center gap-2 text-violet-600 dark:text-violet-400 mb-2">
              <i class="pi pi-credit-card text-sm" />
              <span class="text-xs font-semibold uppercase tracking-wider">Dompet Aktif</span>
            </div>
            <p class="text-2xl font-bold text-surface-800 dark:text-surface-100">
              {{ data.summary.wallet_count }}
            </p>
            <p class="text-xs text-surface-400 mt-1">Dompet</p>
          </div>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- CHART ROW — Pie + Bar                                        -->
      <!-- ============================================================ -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <!-- Pie Chart: Pengeluaran per Wallet -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5">
          <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200 mb-4">
            <i class="pi pi-chart-pie text-xs mr-1" /> Pengeluaran per Dompet
          </h3>
          <div v-if="data.expense_by_wallet.length > 0" class="flex items-center justify-center" style="height: 280px;">
            <canvas ref="pieChartRef"></canvas>
          </div>
          <div v-else class="flex items-center justify-center h-52 text-surface-400 text-sm">
            Belum ada pengeluaran bulan ini.
          </div>
        </div>

        <!-- Bar Chart: Trend 6 bulan -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5">
          <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200 mb-4">
            <i class="pi pi-chart-bar text-xs mr-1" /> Tren 6 Bulan Terakhir
          </h3>
          <div v-if="data.monthly_trend.length > 0" style="height: 280px;">
            <canvas ref="barChartRef"></canvas>
          </div>
          <div v-else class="flex items-center justify-center h-52 text-surface-400 text-sm">
            Belum ada data tren.
          </div>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- BUDGET ALERTS                                                -->
      <!-- ============================================================ -->
      <div
        v-if="data.budget_alerts.length > 0"
        class="bg-amber-50 dark:bg-amber-500/5 rounded-2xl border border-amber-200 dark:border-amber-500/20 p-4"
      >
        <div class="flex items-center gap-2 mb-3">
          <i class="pi pi-exclamation-triangle text-amber-600 dark:text-amber-400" />
          <h3 class="text-sm font-semibold text-amber-700 dark:text-amber-300">
            Peringatan Budget ({{ data.budget_alerts.length }})
          </h3>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
          <div
            v-for="alert in data.budget_alerts"
            :key="alert.id"
            class="flex items-center gap-3 bg-white dark:bg-surface-900 rounded-xl p-3 border border-amber-200 dark:border-amber-500/20"
          >
            <div
              class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0"
              :style="{ backgroundColor: (alert.color || '#f59e0b') + '20' }"
            >
              <i :class="alert.icon || 'pi pi-wallet'" :style="{ color: alert.color || '#f59e0b' }" class="text-sm" />
            </div>
            <div class="flex-1 min-w-0">
              <p class="text-sm font-medium text-surface-800 dark:text-surface-100 truncate">{{ alert.name }}</p>
              <p class="text-xs text-amber-600 dark:text-amber-400">
                {{ alert.percentage }}% — {{ formatCurrency(alert.spent) }} / {{ formatCurrency(alert.budget) }}
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- WALLET OVERVIEW                                              -->
      <!-- ============================================================ -->
      <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5">
        <div class="flex items-center justify-between mb-4">
          <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200">
            <i class="pi pi-wallet text-xs mr-1" /> Dompet Keluarga
          </h3>
          <Button
            icon="pi pi-arrow-right"
            label="Lihat Semua"
            text
            size="small"
            @click="$router.push({ name: 'wallets' })"
          />
        </div>

        <div v-if="data.wallets.length === 0" class="text-center py-8 text-surface-400 text-sm">
          Belum ada dompet. Mulai buat dompet pertamamu.
        </div>

        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
          <div
            v-for="wallet in data.wallets"
            :key="wallet.id"
            class="rounded-xl border border-surface-200 dark:border-surface-700 p-4 hover:border-teal-300 dark:hover:border-teal-600 transition-colors cursor-pointer"
            @click="$router.push({ name: 'transactions', query: { wallet_id: wallet.id } })"
          >
            <div class="flex items-center gap-3 mb-3">
              <div
                class="w-10 h-10 rounded-lg flex items-center justify-center"
                :style="{ backgroundColor: (wallet.color || '#14b8a6') + '20' }"
              >
                <i :class="wallet.icon || 'pi pi-wallet'" class="text-lg" :style="{ color: wallet.color || '#14b8a6' }" />
              </div>
              <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2">
                  <p class="font-medium text-surface-800 dark:text-surface-100 truncate">{{ wallet.name }}</p>
                  <i v-if="wallet.is_pinned" class="pi pi-star-fill text-xs text-amber-500" />
                </div>
                <span class="text-[10px] px-1.5 py-0.5 rounded font-semibold uppercase tracking-wider"
                  :class="wallet.type === 'savings'
                    ? 'bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400'
                    : 'bg-surface-100 dark:bg-surface-800 text-surface-500 dark:text-surface-400'"
                >
                  {{ wallet.type === 'savings' ? 'Tabungan' : 'Regular' }}
                </span>
              </div>
            </div>

            <!-- Budget progress (regular only) -->
            <template v-if="wallet.type === 'regular' && wallet.current_month.budget > 0">
              <div class="flex items-center justify-between text-xs mb-1.5">
                <span class="text-surface-500 dark:text-surface-400">
                  {{ formatCurrency(wallet.current_month.spent) }} / {{ formatCurrency(wallet.current_month.budget) }}
                </span>
                <span
                  class="font-semibold"
                  :class="wallet.current_month.percentage >= 100 ? 'text-rose-600 dark:text-rose-400'
                    : wallet.current_month.percentage >= (wallet.alert_threshold || 80) ? 'text-amber-600 dark:text-amber-400'
                    : 'text-emerald-600 dark:text-emerald-400'"
                >
                  {{ wallet.current_month.percentage }}%
                </span>
              </div>
              <div class="w-full h-2 bg-surface-100 dark:bg-surface-800 rounded-full overflow-hidden">
                <div
                  class="h-full rounded-full transition-all duration-500"
                  :class="wallet.current_month.percentage >= 100 ? 'bg-rose-500'
                    : wallet.current_month.percentage >= (wallet.alert_threshold || 80) ? 'bg-amber-500'
                    : 'bg-emerald-500'"
                  :style="{ width: Math.min(wallet.current_month.percentage, 100) + '%' }"
                />
              </div>
            </template>

            <!-- Savings progress -->
            <template v-else-if="wallet.type === 'savings' && wallet.savings_target > 0">
              <div class="flex items-center justify-between text-xs mb-1.5">
                <span class="text-surface-500 dark:text-surface-400">
                  {{ formatCurrency(wallet.current_month.income) }}
                </span>
                <span class="font-semibold text-indigo-600 dark:text-indigo-400">
                  Target: {{ formatCurrency(wallet.savings_target) }}
                </span>
              </div>
              <div class="w-full h-2 bg-surface-100 dark:bg-surface-800 rounded-full overflow-hidden">
                <div
                  class="h-full rounded-full bg-indigo-500 transition-all duration-500"
                  :style="{ width: Math.min((wallet.current_month.income / wallet.savings_target) * 100, 100) + '%' }"
                />
              </div>
            </template>

            <!-- No budget set -->
            <div v-else class="text-xs text-surface-400 mt-1">
              <span v-if="wallet.type === 'regular'">Budget belum diatur</span>
              <span v-else>Target belum diatur</span>
            </div>
          </div>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- BOTTOM ROW — Recent Transactions + Upcoming Bills            -->
      <!-- ============================================================ -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">

        <!-- Recent Transactions (2/3 width) -->
        <div class="lg:col-span-2 bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5">
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200">
              <i class="pi pi-receipt text-xs mr-1" /> Transaksi Terbaru
            </h3>
            <Button
              icon="pi pi-arrow-right"
              label="Lihat Semua"
              text
              size="small"
              @click="$router.push({ name: 'transactions' })"
            />
          </div>

          <div v-if="data.recent_transactions.length === 0" class="text-center py-8 text-surface-400 text-sm">
            Belum ada transaksi. Mulai catat transaksi pertamamu.
          </div>

          <div v-else class="divide-y divide-surface-100 dark:divide-surface-800">
            <div
              v-for="tx in data.recent_transactions"
              :key="tx.id"
              class="flex items-center gap-3 py-3 first:pt-0 last:pb-0"
            >
              <!-- Icon wallet -->
              <div
                class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0"
                :style="{ backgroundColor: (tx.wallet?.color || '#14b8a6') + '20' }"
              >
                <i
                  :class="tx.wallet?.icon || 'pi pi-wallet'"
                  class="text-sm"
                  :style="{ color: tx.wallet?.color || '#14b8a6' }"
                />
              </div>

              <!-- Detail -->
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-surface-800 dark:text-surface-100 truncate">
                  {{ tx.description }}
                </p>
                <div class="flex items-center gap-2 text-xs text-surface-400">
                  <span>{{ tx.wallet?.name }}</span>
                  <span>•</span>
                  <span>{{ formatDateShort(tx.transaction_date) }}</span>
                </div>
              </div>

              <!-- Amount — income/transfer_in = hijau +, expense/transfer_out = merah - -->
              <p
                class="font-bold text-sm shrink-0"
                :class="(tx.type === 'income' || tx.type === 'transfer_in')
                  ? 'text-emerald-600 dark:text-emerald-400'
                  : 'text-rose-600 dark:text-rose-400'"
              >
                {{ (tx.type === 'income' || tx.type === 'transfer_in') ? '+' : '-' }}{{ formatCurrency(tx.amount) }}
              </p>
            </div>
          </div>
        </div>

        <!-- Upcoming Bills (1/3 width) -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5">
          <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200">
              <i class="pi pi-bell text-xs mr-1" /> Tagihan Mendatang
            </h3>
            <Button
              icon="pi pi-arrow-right"
              text
              size="small"
              @click="$router.push({ name: 'bill-reminders' })"
            />
          </div>

          <div v-if="data.upcoming_bills.length === 0" class="text-center py-8 text-surface-400 text-sm">
            Tidak ada tagihan mendatang.
          </div>

          <div v-else class="space-y-3">
            <div
              v-for="bill in data.upcoming_bills"
              :key="bill.id"
              class="flex items-center gap-3 p-3 rounded-xl bg-surface-50 dark:bg-surface-800"
            >
              <div
                class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0"
                :class="bill.days_until_due <= 1
                  ? 'bg-rose-50 dark:bg-rose-500/10'
                  : bill.days_until_due <= 3
                    ? 'bg-amber-50 dark:bg-amber-500/10'
                    : 'bg-surface-100 dark:bg-surface-700'"
              >
                <i
                  class="pi pi-bell text-sm"
                  :class="bill.days_until_due <= 1
                    ? 'text-rose-500'
                    : bill.days_until_due <= 3
                      ? 'text-amber-500'
                      : 'text-surface-400'"
                />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-surface-800 dark:text-surface-100 truncate">{{ bill.name }}</p>
                <p class="text-xs text-surface-400">
                  <template v-if="bill.days_until_due === 0">Hari ini!</template>
                  <template v-else-if="bill.days_until_due === 1">Besok</template>
                  <template v-else>{{ bill.days_until_due }} hari lagi</template>
                </p>
              </div>
              <p v-if="bill.amount" class="text-sm font-bold text-surface-700 dark:text-surface-200 shrink-0">
                {{ formatCurrency(bill.amount) }}
              </p>
            </div>
          </div>
        </div>
      </div>

    </template>

    <!-- ============================================================== -->
    <!-- LOADING STATE                                                  -->
    <!-- ============================================================== -->
    <template v-else>
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div v-for="i in 4" :key="i" class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 animate-pulse">
          <div class="h-4 bg-surface-200 dark:bg-surface-700 rounded w-1/2 mb-3" />
          <div class="h-8 bg-surface-200 dark:bg-surface-700 rounded w-3/4" />
        </div>
      </div>
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div v-for="i in 2" :key="i" class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 animate-pulse h-80" />
      </div>
    </template>

  </div>
</template>

<script setup>
import { ref, computed, onMounted, nextTick, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useToast } from 'primevue/usetoast';
import Chart from 'chart.js/auto';

import Button from 'primevue/button';

import { useAuthStore } from '@/stores/auth';
import { useFormatCurrency } from '@/composables/useFormatCurrency';
import { dashboardApi } from '@/api/dashboard';

const router = useRouter();
const authStore = useAuthStore();
const toast = useToast();
const { formatCurrency } = useFormatCurrency();

// ==================== STATE ====================

const loading = ref(true);
const noFamily = ref(false);

/**
 * Data dashboard dari API /dashboard/summary.
 * Diisi saat onMounted, default kosong agar template tidak error.
 */
const data = ref({
    summary: {
        income_this_month: 0,
        expense_this_month: 0,
        net_this_month: 0,
        income_last_month: 0,
        expense_last_month: 0,
        wallet_count: 0,
    },
    wallets: [],
    expense_by_wallet: [],
    monthly_trend: [],
    recent_transactions: [],
    upcoming_bills: [],
    budget_alerts: [],
});

// Chart refs
const pieChartRef = ref(null);
const barChartRef = ref(null);
let pieChartInstance = null;
let barChartInstance = null;

// ==================== COMPUTED ====================

const userName = computed(() => authStore.userName || 'User');

/**
 * Persentase perubahan pemasukan dibanding bulan lalu.
 * Return null jika bulan lalu = 0 (menghindari divide by zero).
 */
const incomeChange = computed(() => {
    const last = data.value.summary.income_last_month;
    const current = data.value.summary.income_this_month;
    if (last === 0) return current > 0 ? 100 : null;
    return Math.round(((current - last) / last) * 100);
});

const expenseChange = computed(() => {
    const last = data.value.summary.expense_last_month;
    const current = data.value.summary.expense_this_month;
    if (last === 0) return current > 0 ? 100 : null;
    return Math.round(((current - last) / last) * 100);
});

// ==================== LIFECYCLE ====================

onMounted(async () => {
    await fetchDashboard();
});

// ==================== METHODS ====================

async function fetchDashboard() {
    loading.value = true;
    try {
        const response = await dashboardApi.getSummary();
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
            detail: 'Tidak dapat memuat data dashboard.',
            life: 3000,
        });
    } finally {
        loading.value = false;
    }

    // PENTING: render chart HARUS setelah loading=false, karena canvas
    // dibungkus oleh <template v-else-if="!loading"> — kalau dipanggil
    // saat loading masih true, ref pieChartRef/barChartRef = null dan
    // chart tidak akan tergambar. nextTick memastikan DOM sudah update.
    if (!noFamily.value && data.value) {
        await nextTick();
        renderPieChart();
        renderBarChart();
    }
}

/**
 * Render Doughnut chart: Pengeluaran per Wallet bulan ini.
 * Warna mengikuti warna wallet masing-masing.
 */
function renderPieChart() {
    if (!pieChartRef.value || data.value.expense_by_wallet.length === 0) return;

    // Destroy existing chart instance
    if (pieChartInstance) pieChartInstance.destroy();

    const ctx = pieChartRef.value.getContext('2d');
    const items = data.value.expense_by_wallet;

    pieChartInstance = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: items.map(i => i.name),
            datasets: [{
                data: items.map(i => parseFloat(i.total)),
                backgroundColor: items.map(i => i.color || '#6b7280'),
                borderWidth: 2,
                borderColor: document.documentElement.classList.contains('dark') ? '#1e293b' : '#ffffff',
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
                        padding: 16,
                        usePointStyle: true,
                        pointStyleWidth: 10,
                        font: { size: 11 },
                        color: document.documentElement.classList.contains('dark') ? '#94a3b8' : '#64748b',
                    },
                },
                tooltip: {
                    callbacks: {
                        label: (context) => {
                            const total = context.dataset.data.reduce((a, b) => a + b, 0);
                            const value = context.parsed;
                            const pct = total > 0 ? Math.round((value / total) * 100) : 0;
                            return ` ${context.label}: ${formatCurrency(value)} (${pct}%)`;
                        },
                    },
                },
            },
        },
    });
}

/**
 * Render Bar chart: Tren Income vs Expense 6 bulan terakhir.
 */
function renderBarChart() {
    if (!barChartRef.value || data.value.monthly_trend.length === 0) return;

    if (barChartInstance) barChartInstance.destroy();

    const ctx = barChartRef.value.getContext('2d');
    const trend = data.value.monthly_trend;
    const isDark = document.documentElement.classList.contains('dark');

    barChartInstance = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: trend.map(t => t.month_short),
            datasets: [
                {
                    label: 'Pemasukan',
                    data: trend.map(t => t.income),
                    backgroundColor: isDark ? 'rgba(52, 211, 153, 0.7)' : 'rgba(16, 185, 129, 0.7)',
                    borderRadius: 6,
                    borderSkipped: false,
                },
                {
                    label: 'Pengeluaran',
                    data: trend.map(t => t.expense),
                    backgroundColor: isDark ? 'rgba(251, 113, 133, 0.7)' : 'rgba(244, 63, 94, 0.7)',
                    borderRadius: 6,
                    borderSkipped: false,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        color: isDark ? '#94a3b8' : '#64748b',
                        font: { size: 11 },
                    },
                },
                y: {
                    beginAtZero: true,
                    grid: {
                        color: isDark ? 'rgba(148,163,184,0.1)' : 'rgba(0,0,0,0.05)',
                    },
                    ticks: {
                        color: isDark ? '#94a3b8' : '#64748b',
                        font: { size: 11 },
                        callback: (value) => {
                            if (value >= 1_000_000) return (value / 1_000_000).toFixed(1) + ' jt';
                            if (value >= 1_000) return (value / 1_000).toFixed(0) + ' rb';
                            return value;
                        },
                    },
                },
            },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 16,
                        usePointStyle: true,
                        pointStyleWidth: 10,
                        font: { size: 11 },
                        color: isDark ? '#94a3b8' : '#64748b',
                    },
                },
                tooltip: {
                    callbacks: {
                        label: (context) => ` ${context.dataset.label}: ${formatCurrency(context.parsed.y)}`,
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
