<!--
  ==========================================================================
  RecurringListView — Halaman Daftar & Kelola Transaksi Berulang
  ==========================================================================

  Menampilkan semua recurring transaction (template transaksi otomatis).
  Admin bisa membuat, edit, pause/resume, execute manual, dan hapus.

  FITUR:
  1. Daftar recurring dalam DataTable dengan kolom: deskripsi, tipe, jumlah,
     frekuensi, due date berikutnya, status aktif
  2. Filter: tipe (income/expense), frekuensi, status aktif
  3. Toggle pause/resume
  4. Execute manual — buat transaksi sekarang
  5. Dialog tambah/edit recurring

  AKSES:
  - Semua anggota bisa melihat daftar
  - Hanya admin yang bisa CRUD, toggle, dan execute
-->

<template>
  <div class="space-y-6">

    <!-- ============================================================== -->
    <!-- HEADER — Judul + Filter + Tombol Tambah                       -->
    <!-- ============================================================== -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-surface-800 dark:text-surface-100">
          Transaksi Berulang
        </h1>
        <p class="text-sm text-surface-500 dark:text-surface-400 mt-1">
          Template transaksi yang berjalan otomatis secara berkala
        </p>
      </div>

      <div class="flex items-center gap-2">
        <!-- Filter tipe -->
        <Select
          v-model="filterType"
          :options="typeOptions"
          optionLabel="label"
          optionValue="value"
          placeholder="Semua Tipe"
          class="w-36"
          showClear
        />

        <!-- Filter frekuensi -->
        <Select
          v-model="filterFrequency"
          :options="frequencyOptions"
          optionLabel="label"
          optionValue="value"
          placeholder="Semua Frek."
          class="w-36"
          showClear
        />

        <!-- Tombol Tambah (Admin only) -->
        <Button
          v-if="authStore.isAdmin"
          icon="pi pi-plus"
          label="Tambah"
          size="small"
          @click="openCreateDialog"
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
      <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center">
        <i class="pi pi-users text-2xl text-amber-500" />
      </div>
      <h3 class="text-lg font-semibold text-surface-700 dark:text-surface-200 mb-1">
        Belum Punya Keluarga
      </h3>
      <p class="text-sm text-surface-500 dark:text-surface-400 mb-4">
        Bergabung dengan keluarga terlebih dahulu.
      </p>
      <Button icon="pi pi-users" label="Ke Halaman Keluarga" @click="$router.push({ name: 'family' })" />
    </div>

    <!-- ============================================================== -->
    <!-- LOADING STATE                                                  -->
    <!-- ============================================================== -->
    <div v-else-if="loading" class="space-y-3">
      <div
        v-for="i in 4" :key="i"
        class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 animate-pulse"
      >
        <div class="flex items-center gap-4">
          <div class="w-10 h-10 rounded-xl bg-surface-200 dark:bg-surface-700" />
          <div class="flex-1 space-y-2">
            <div class="h-4 bg-surface-200 dark:bg-surface-700 rounded w-1/3" />
            <div class="h-3 bg-surface-200 dark:bg-surface-700 rounded w-1/5" />
          </div>
          <div class="h-6 bg-surface-200 dark:bg-surface-700 rounded w-20" />
        </div>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- EMPTY STATE                                                    -->
    <!-- ============================================================== -->
    <div
      v-else-if="recurrings.length === 0"
      class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-12 text-center"
    >
      <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center">
        <i class="pi pi-sync text-2xl text-primary-500" />
      </div>
      <h3 class="text-lg font-semibold text-surface-700 dark:text-surface-200 mb-1">
        Belum Ada Transaksi Berulang
      </h3>
      <p class="text-sm text-surface-500 dark:text-surface-400 mb-4">
        Buat transaksi berulang untuk otomatiskan pencatatan gaji, cicilan, atau langganan.
      </p>
      <Button
        v-if="authStore.isAdmin"
        icon="pi pi-plus"
        label="Buat Transaksi Berulang"
        @click="openCreateDialog"
      />
    </div>

    <!-- ============================================================== -->
    <!-- RECURRING LIST — Card-based                                    -->
    <!-- ============================================================== -->
    <div v-else class="space-y-3">
      <div
        v-for="item in recurrings"
        :key="item.id"
        class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 transition-all duration-200 hover:shadow-lg hover:shadow-surface-200/50 dark:hover:shadow-surface-950/50"
        :class="{ 'opacity-50': !item.is_active }"
      >
        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
          <!-- Ikon tipe: income hijau, expense merah, transfer biru -->
          <div
            class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
            :class="typeIconBg(item.type)"
          >
            <i :class="[typeIconClass(item.type), 'text-lg']" />
          </div>

          <!-- Info utama -->
          <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <h3 class="font-semibold text-surface-800 dark:text-surface-100 truncate">
                {{ item.description }}
              </h3>
              <Tag
                :value="frequencyLabel(item.frequency)"
                severity="secondary"
                class="!text-[10px] !py-0 !px-1.5"
              />
              <!-- Badge khusus untuk transfer otomatis — supaya user cepat kenali -->
              <Tag
                v-if="item.type === 'transfer'"
                value="Transfer Otomatis"
                severity="info"
                class="!text-[10px] !py-0 !px-1.5"
              />
              <Tag
                v-if="!item.is_active"
                value="Dijeda"
                severity="warn"
                class="!text-[10px] !py-0 !px-1.5"
              />
            </div>
            <div class="flex items-center gap-3 mt-1 text-xs text-surface-500 dark:text-surface-400 flex-wrap">
              <!-- Transfer: tampil arah "A → B". Lain: hanya nama wallet. -->
              <span v-if="item.type === 'transfer' && item.wallet && item.to_wallet">
                <i class="pi pi-wallet mr-1" />{{ item.wallet.name }}
                <i class="pi pi-arrow-right mx-1" />{{ item.to_wallet.name }}
              </span>
              <span v-else-if="item.wallet">
                <i class="pi pi-wallet mr-1" />{{ item.wallet.name }}
              </span>
              <span>
                <i class="pi pi-calendar mr-1" />Berikutnya: {{ formatDate(item.next_due_date) }}
              </span>
              <span v-if="item.last_executed_at" class="hidden sm:inline">
                <i class="pi pi-check-circle mr-1" />Terakhir: {{ formatDate(item.last_executed_at) }}
              </span>
            </div>
          </div>

          <!-- Jumlah — transfer biru tanpa tanda +/-, karena net ke family = 0 -->
          <div class="text-right shrink-0">
            <p
              class="text-lg font-bold"
              :class="amountColor(item.type)"
            >
              {{ amountPrefix(item.type) }}{{ formatCurrency(item.amount) }}
            </p>
          </div>

          <!-- Aksi (Admin only) -->
          <div v-if="authStore.isAdmin" class="flex items-center gap-1 shrink-0">
            <!-- Toggle pause/resume -->
            <Button
              :icon="item.is_active ? 'pi pi-pause' : 'pi pi-play'"
              text rounded size="small"
              :class="item.is_active ? 'text-amber-500' : 'text-green-500'"
              v-tooltip.top="item.is_active ? 'Jeda' : 'Aktifkan'"
              @click="handleToggle(item)"
            />
            <!-- Execute manual -->
            <Button
              icon="pi pi-bolt"
              text rounded size="small"
              class="text-primary-500"
              v-tooltip.top="'Eksekusi sekarang'"
              :disabled="!item.is_active"
              @click="handleExecute(item)"
            />
            <!-- Edit -->
            <Button
              icon="pi pi-pencil"
              text rounded size="small"
              class="text-surface-400"
              v-tooltip.top="'Edit'"
              @click="openEditDialog(item)"
            />
            <!-- Hapus -->
            <Button
              icon="pi pi-trash"
              text rounded size="small"
              class="text-surface-400 hover:!text-red-500"
              v-tooltip.top="'Hapus'"
              @click="confirmDelete(item)"
            />
          </div>
        </div>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- DIALOG: Tambah / Edit Recurring Transaction                    -->
    <!-- ============================================================== -->
    <Dialog
      v-model:visible="dialogVisible"
      :header="isEditing ? 'Edit Transaksi Berulang' : 'Tambah Transaksi Berulang'"
      modal
      :style="{ width: '520px' }"
      :dismissableMask="true"
    >
      <div class="space-y-4 pt-2">
        <!-- Tipe: income / expense / transfer -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Tipe <span class="text-red-400">*</span>
          </label>
          <div class="flex gap-2">
            <div
              v-for="opt in typeDialogOptions"
              :key="opt.value"
              class="flex-1 p-3 rounded-xl border-2 cursor-pointer transition-all text-center"
              :class="form.type === opt.value
                ? `border-${opt.color}-500 bg-${opt.color}-50 dark:bg-${opt.color}-500/10`
                : 'border-surface-200 dark:border-surface-700 hover:border-surface-300'"
              @click="setFormType(opt.value)"
            >
              <i :class="[opt.icon, 'text-lg mb-1', form.type === opt.value ? `text-${opt.color}-500` : 'text-surface-400']" />
              <p class="text-sm font-medium text-surface-800 dark:text-surface-100">{{ opt.label }}</p>
            </div>
          </div>
        </div>

        <!-- Deskripsi -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Deskripsi <span class="text-red-400">*</span>
          </label>
          <InputText
            v-model="form.description"
            placeholder="Contoh: Gaji bulanan, Cicilan rumah"
            class="w-full"
            :invalid="!!formErrors.description"
          />
          <small v-if="formErrors.description" class="text-red-400">{{ formErrors.description }}</small>
        </div>

        <!-- Jumlah -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Jumlah <span class="text-red-400">*</span>
          </label>
          <InputNumber
            v-model="form.amount"
            mode="currency" currency="IDR" locale="id-ID"
            :minFractionDigits="0" :maxFractionDigits="0"
            class="w-full"
            placeholder="Rp 0"
            :invalid="!!formErrors.amount"
          />
          <small v-if="formErrors.amount" class="text-red-400">{{ formErrors.amount }}</small>
        </div>

        <!-- Wallet asal (semua tipe) — label berbeda untuk transfer -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            {{ form.type === 'transfer' ? 'Dompet Asal' : 'Dompet' }} <span class="text-red-400">*</span>
          </label>
          <Select
            v-model="form.wallet_id"
            :options="walletOptions"
            optionLabel="name"
            optionValue="id"
            placeholder="Pilih dompet"
            class="w-full"
            :invalid="!!formErrors.wallet_id"
          />
          <small v-if="formErrors.wallet_id" class="text-red-400">{{ formErrors.wallet_id }}</small>
        </div>

        <!-- Wallet tujuan — hanya untuk tipe transfer -->
        <div v-if="form.type === 'transfer'">
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Dompet Tujuan <span class="text-red-400">*</span>
          </label>
          <Select
            v-model="form.to_wallet_id"
            :options="toWalletOptions"
            optionLabel="name"
            optionValue="id"
            placeholder="Pilih dompet tujuan"
            class="w-full"
            :invalid="!!formErrors.to_wallet_id"
          />
          <small v-if="formErrors.to_wallet_id" class="text-red-400">{{ formErrors.to_wallet_id }}</small>
          <p class="text-xs text-surface-500 dark:text-surface-400 mt-1">
            Tiap eksekusi akan membuat pasangan transfer_out + transfer_in otomatis.
          </p>
        </div>

        <!-- Frekuensi -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Frekuensi <span class="text-red-400">*</span>
          </label>
          <Select
            v-model="form.frequency"
            :options="frequencyOptions"
            optionLabel="label"
            optionValue="value"
            placeholder="Pilih frekuensi"
            class="w-full"
            :invalid="!!formErrors.frequency"
          />
          <small v-if="formErrors.frequency" class="text-red-400">{{ formErrors.frequency }}</small>
        </div>

        <!-- Tanggal mulai & berakhir -->
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
              Tanggal Mulai <span class="text-red-400">*</span>
            </label>
            <DatePicker
              v-model="form.start_date"
              dateFormat="yy-mm-dd"
              class="w-full"
              placeholder="YYYY-MM-DD"
              :invalid="!!formErrors.start_date"
            />
            <small v-if="formErrors.start_date" class="text-red-400">{{ formErrors.start_date }}</small>
          </div>
          <div>
            <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
              Tanggal Berakhir
            </label>
            <DatePicker
              v-model="form.end_date"
              dateFormat="yy-mm-dd"
              class="w-full"
              placeholder="Opsional"
            />
          </div>
        </div>
      </div>

      <template #footer>
        <Button label="Batal" severity="secondary" text @click="dialogVisible = false" />
        <Button
          :label="isEditing ? 'Simpan' : 'Buat'"
          :icon="isEditing ? 'pi pi-check' : 'pi pi-plus'"
          :loading="submitting"
          @click="submitForm"
        />
      </template>
    </Dialog>

    <!-- Toast & Confirm -->
    <Toast position="top-right" />
    <ConfirmDialog />

  </div>
</template>

<script setup>
/**
 * ==========================================================================
 * SCRIPT SETUP — Logic Halaman Recurring Transactions
 * ==========================================================================
 */

import { ref, computed, onMounted, watch } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import { useAuthStore } from '@/stores/auth';
import { useFormatCurrency } from '@/composables/useFormatCurrency';
import { recurringTransactionApi } from '@/api/recurringTransaction';
import { walletApi } from '@/api/wallet';

// PrimeVue components
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import Dialog from 'primevue/dialog';
import DatePicker from 'primevue/datepicker';
import Toast from 'primevue/toast';
import ConfirmDialog from 'primevue/confirmdialog';

// ==================== COMPOSABLES & STORES ====================

const toast = useToast();
const confirm = useConfirm();
const authStore = useAuthStore();
const { formatCurrency } = useFormatCurrency();

// ==================== STATE ====================

const recurrings = ref([]);
const loading = ref(false);
const noFamily = ref(false);

// Filters
const filterType = ref(null);
const filterFrequency = ref(null);

// Dialog
const dialogVisible = ref(false);
const isEditing = ref(false);
const editingId = ref(null);
const submitting = ref(false);
const formErrors = ref({});

// Form data
const form = ref(getDefaultForm());

// Wallet options untuk dropdown
const walletOptions = ref([]);

// Wallet tujuan untuk transfer — exclude wallet yang sudah dipilih sebagai asal
// supaya user tidak bisa pilih wallet yang sama untuk asal & tujuan.
const toWalletOptions = computed(() =>
    walletOptions.value.filter(w => w.id !== form.value.wallet_id)
);

// ==================== OPTIONS ====================

const typeOptions = [
    { label: 'Pemasukan', value: 'income' },
    { label: 'Pengeluaran', value: 'expense' },
    { label: 'Transfer', value: 'transfer' },
];

// Opsi tipe khusus untuk dialog form (dengan icon + warna).
const typeDialogOptions = [
    { value: 'expense', label: 'Pengeluaran', icon: 'pi pi-arrow-up-right', color: 'red' },
    { value: 'income', label: 'Pemasukan', icon: 'pi pi-arrow-down-left', color: 'green' },
    { value: 'transfer', label: 'Transfer', icon: 'pi pi-arrow-right-arrow-left', color: 'blue' },
];

const frequencyOptions = [
    { label: 'Harian', value: 'daily' },
    { label: 'Mingguan', value: 'weekly' },
    { label: 'Bulanan', value: 'monthly' },
    { label: 'Tahunan', value: 'yearly' },
];

// ==================== HELPERS ====================

function getDefaultForm() {
    return {
        wallet_id: null,
        to_wallet_id: null,
        type: 'expense',
        amount: null,
        description: '',
        frequency: 'monthly',
        start_date: null,
        end_date: null,
    };
}

/**
 * Saat user ganti tipe, reset to_wallet_id kalau bukan transfer — supaya
 * tidak kirim field nyangkut ke backend.
 */
function setFormType(newType) {
    form.value.type = newType;
    if (newType !== 'transfer') {
        form.value.to_wallet_id = null;
    }
}

// Ikon + warna kartu list sesuai tipe recurring.
function typeIconBg(type) {
    if (type === 'income') return 'bg-green-50 dark:bg-green-500/10';
    if (type === 'transfer') return 'bg-blue-50 dark:bg-blue-500/10';
    return 'bg-red-50 dark:bg-red-500/10';
}

function typeIconClass(type) {
    if (type === 'income') return 'pi pi-arrow-down-left text-green-500';
    if (type === 'transfer') return 'pi pi-arrow-right-arrow-left text-blue-500';
    return 'pi pi-arrow-up-right text-red-500';
}

function amountColor(type) {
    if (type === 'income') return 'text-green-500';
    if (type === 'transfer') return 'text-blue-500';
    return 'text-red-500';
}

function amountPrefix(type) {
    if (type === 'income') return '+';
    if (type === 'expense') return '-';
    return ''; // transfer: netral (pindah kantong, bukan uang baru).
}

function frequencyLabel(freq) {
    const map = { daily: 'Harian', weekly: 'Mingguan', monthly: 'Bulanan', yearly: 'Tahunan' };
    return map[freq] || freq;
}

function formatDate(dateStr) {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}

function formatDateForApi(dateVal) {
    if (!dateVal) return null;
    if (typeof dateVal === 'string') return dateVal;
    const d = new Date(dateVal);
    const year = d.getFullYear();
    const month = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

// ==================== FETCH DATA ====================

async function fetchRecurrings() {
    loading.value = true;
    noFamily.value = false;
    try {
        const params = {};
        if (filterType.value) params.type = filterType.value;
        if (filterFrequency.value) params.frequency = filterFrequency.value;

        const { data } = await recurringTransactionApi.index(params);
        recurrings.value = data.data;
    } catch (error) {
        if (error.response?.status === 403) {
            noFamily.value = true;
        } else {
            toast.add({ severity: 'error', summary: 'Error', detail: 'Gagal memuat data.', life: 3000 });
        }
    } finally {
        loading.value = false;
    }
}

async function fetchWallets() {
    try {
        const { data } = await walletApi.index({ is_active: 1 });
        walletOptions.value = data.data;
    } catch { /* silent */ }
}

// ==================== CRUD ACTIONS ====================

function openCreateDialog() {
    isEditing.value = false;
    editingId.value = null;
    form.value = getDefaultForm();
    formErrors.value = {};
    dialogVisible.value = true;
}

function openEditDialog(item) {
    isEditing.value = true;
    editingId.value = item.id;
    form.value = {
        wallet_id: item.wallet_id,
        to_wallet_id: item.to_wallet_id ?? null,
        type: item.type,
        amount: parseFloat(item.amount),
        description: item.description,
        frequency: item.frequency,
        start_date: item.start_date ? new Date(item.start_date) : null,
        end_date: item.end_date ? new Date(item.end_date) : null,
    };
    formErrors.value = {};
    dialogVisible.value = true;
}

async function submitForm() {
    submitting.value = true;
    formErrors.value = {};
    try {
        const payload = {
            ...form.value,
            // Untuk non-transfer, pastikan to_wallet_id null supaya tidak
            // tersimpan nyangkut (backend juga membersihkan, ini jaga-jaga).
            to_wallet_id: form.value.type === 'transfer' ? form.value.to_wallet_id : null,
            start_date: formatDateForApi(form.value.start_date),
            end_date: formatDateForApi(form.value.end_date),
        };

        if (isEditing.value) {
            await recurringTransactionApi.update(editingId.value, payload);
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Transaksi berulang diupdate.', life: 3000 });
        } else {
            await recurringTransactionApi.store(payload);
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Transaksi berulang dibuat.', life: 3000 });
        }
        dialogVisible.value = false;
        fetchRecurrings();
    } catch (error) {
        if (error.response?.status === 422) {
            const errors = error.response.data.errors || {};
            Object.keys(errors).forEach(key => { formErrors.value[key] = errors[key][0]; });
        } else {
            toast.add({ severity: 'error', summary: 'Error', detail: error.response?.data?.message || 'Gagal menyimpan.', life: 3000 });
        }
    } finally {
        submitting.value = false;
    }
}

async function handleToggle(item) {
    try {
        await recurringTransactionApi.toggle(item.id);
        toast.add({ severity: 'success', summary: 'Berhasil', detail: `"${item.description}" ${item.is_active ? 'dijeda' : 'diaktifkan'}.`, life: 3000 });
        fetchRecurrings();
    } catch {
        toast.add({ severity: 'error', summary: 'Error', detail: 'Gagal mengubah status.', life: 3000 });
    }
}

async function handleExecute(item) {
    confirm.require({
        message: `Buat transaksi "${item.description}" senilai ${formatCurrency(item.amount)} sekarang?`,
        header: 'Eksekusi Manual',
        icon: 'pi pi-bolt',
        acceptLabel: 'Ya, Eksekusi',
        rejectLabel: 'Batal',
        accept: async () => {
            try {
                await recurringTransactionApi.execute(item.id);
                toast.add({ severity: 'success', summary: 'Berhasil', detail: `Transaksi dari "${item.description}" berhasil dibuat.`, life: 3000 });
                fetchRecurrings();
            } catch (error) {
                toast.add({ severity: 'error', summary: 'Error', detail: error.response?.data?.message || 'Gagal mengeksekusi.', life: 3000 });
            }
        },
    });
}

function confirmDelete(item) {
    confirm.require({
        message: `Yakin ingin menghapus "${item.description}"? Aksi ini tidak bisa dibatalkan.`,
        header: 'Hapus Transaksi Berulang',
        icon: 'pi pi-trash',
        acceptLabel: 'Ya, Hapus',
        rejectLabel: 'Batal',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await recurringTransactionApi.destroy(item.id);
                toast.add({ severity: 'success', summary: 'Berhasil', detail: `"${item.description}" berhasil dihapus.`, life: 3000 });
                fetchRecurrings();
            } catch {
                toast.add({ severity: 'error', summary: 'Error', detail: 'Gagal menghapus.', life: 3000 });
            }
        },
    });
}

// ==================== WATCHERS ====================

watch([filterType, filterFrequency], () => {
    fetchRecurrings();
});

// ==================== LIFECYCLE ====================

onMounted(() => {
    fetchRecurrings();
    fetchWallets();
});
</script>
