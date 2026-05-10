<!--
  ==========================================================================
  BillReminderListView — Halaman Daftar & Kelola Pengingat Tagihan
  ==========================================================================

  Menampilkan semua bill reminder (pengingat tagihan bulanan).
  Admin bisa membuat, edit, toggle aktif/nonaktif, dan hapus.

  PERBEDAAN DENGAN RECURRING:
  - Recurring = auto-buat transaksi (jumlah tetap)
  - Bill Reminder = hanya kirim notifikasi (jumlah bisa berubah)

  FITUR:
  1. Daftar reminder dalam card list
  2. Filter: status aktif
  3. Toggle aktif/nonaktif
  4. Dialog tambah/edit reminder

  AKSES:
  - Semua anggota bisa melihat daftar
  - Hanya admin yang bisa CRUD dan toggle
-->

<template>
  <div class="space-y-6">

    <!-- ============================================================== -->
    <!-- HEADER                                                         -->
    <!-- ============================================================== -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-surface-800 dark:text-surface-100">
          Pengingat Tagihan
        </h1>
        <p class="text-sm text-surface-500 dark:text-surface-400 mt-1">
          Daftar tagihan rutin yang akan mengirim notifikasi sebelum jatuh tempo
        </p>
      </div>

      <div class="flex items-center gap-2">
        <!-- Toggle aktif/semua -->
        <Select
          v-model="filterActive"
          :options="activeOptions"
          optionLabel="label"
          optionValue="value"
          placeholder="Semua Status"
          class="w-36"
          showClear
        />

        <!-- Tombol tambah (Admin only) -->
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
    <div v-else-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <div
        v-for="i in 6" :key="i"
        class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 animate-pulse"
      >
        <div class="flex items-center gap-3 mb-3">
          <div class="w-10 h-10 rounded-xl bg-surface-200 dark:bg-surface-700" />
          <div class="flex-1 space-y-2">
            <div class="h-4 bg-surface-200 dark:bg-surface-700 rounded w-2/3" />
            <div class="h-3 bg-surface-200 dark:bg-surface-700 rounded w-1/3" />
          </div>
        </div>
        <div class="h-3 bg-surface-200 dark:bg-surface-700 rounded w-1/2" />
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- EMPTY STATE                                                    -->
    <!-- ============================================================== -->
    <div
      v-else-if="reminders.length === 0"
      class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-12 text-center"
    >
      <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center">
        <i class="pi pi-bell text-2xl text-primary-500" />
      </div>
      <h3 class="text-lg font-semibold text-surface-700 dark:text-surface-200 mb-1">
        Belum Ada Pengingat Tagihan
      </h3>
      <p class="text-sm text-surface-500 dark:text-surface-400 mb-4">
        Tambahkan tagihan rutin agar tidak lupa bayar listrik, wifi, atau cicilan.
      </p>
      <Button
        v-if="authStore.isAdmin"
        icon="pi pi-plus"
        label="Tambah Pengingat"
        @click="openCreateDialog"
      />
    </div>

    <!-- ============================================================== -->
    <!-- BILL REMINDER CARDS GRID                                       -->
    <!-- ============================================================== -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <div
        v-for="item in reminders"
        :key="item.id"
        class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 overflow-hidden transition-all duration-200 hover:shadow-lg hover:shadow-surface-200/50 dark:hover:shadow-surface-950/50 group"
        :class="{ 'opacity-50': !item.is_active }"
      >
        <div class="p-5">
          <!-- Header: ikon + nama + aksi -->
          <div class="flex items-start justify-between gap-2 mb-3">
            <div class="flex items-center gap-3 min-w-0">
              <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center shrink-0">
                <i class="pi pi-bell text-lg text-amber-500" />
              </div>
              <div class="min-w-0">
                <div class="flex items-center gap-1.5">
                  <h3 class="font-semibold text-surface-800 dark:text-surface-100 truncate">
                    {{ item.name }}
                  </h3>
                  <Tag
                    v-if="!item.is_active"
                    value="Nonaktif"
                    severity="secondary"
                    class="!text-[10px] !py-0 !px-1.5"
                  />
                </div>
                <p v-if="item.wallet" class="text-xs text-surface-500 dark:text-surface-400">
                  <i class="pi pi-wallet mr-1" />{{ item.wallet.name }}
                </p>
              </div>
            </div>

            <!-- Aksi (Admin, hover/mobile) -->
            <div v-if="authStore.isAdmin" class="flex items-center gap-0.5 opacity-100 sm:opacity-0 group-hover:opacity-100 transition-opacity">
              <Button
                :icon="item.is_active ? 'pi pi-pause' : 'pi pi-play'"
                text rounded size="small"
                :class="item.is_active ? 'text-amber-500' : 'text-green-500'"
                v-tooltip.top="item.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                @click="handleToggle(item)"
              />
              <Button
                icon="pi pi-pencil"
                text rounded size="small"
                class="text-surface-400"
                v-tooltip.top="'Edit'"
                @click="openEditDialog(item)"
              />
              <Button
                icon="pi pi-trash"
                text rounded size="small"
                class="text-surface-400 hover:!text-red-500"
                v-tooltip.top="'Hapus'"
                @click="confirmDelete(item)"
              />
            </div>
          </div>

          <!-- Info: jatuh tempo + jumlah + reminder -->
          <div class="space-y-2">
            <div class="flex items-center justify-between">
              <span class="text-xs text-surface-500 dark:text-surface-400">
                <i class="pi pi-calendar mr-1" />Jatuh tempo tanggal
              </span>
              <span class="text-sm font-bold text-surface-800 dark:text-surface-100">
                {{ item.due_day }}
              </span>
            </div>

            <div v-if="item.amount" class="flex items-center justify-between">
              <span class="text-xs text-surface-500 dark:text-surface-400">
                <i class="pi pi-money-bill mr-1" />Perkiraan nominal
              </span>
              <span class="text-sm font-semibold text-red-500">
                {{ formatCurrency(item.amount) }}
              </span>
            </div>

            <div class="flex items-center justify-between">
              <span class="text-xs text-surface-500 dark:text-surface-400">
                <i class="pi pi-bell mr-1" />Ingatkan
              </span>
              <span class="text-xs font-medium text-surface-700 dark:text-surface-300">
                {{ item.remind_days_before }} hari sebelumnya
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- DIALOG: Tambah / Edit Bill Reminder                            -->
    <!-- ============================================================== -->
    <Dialog
      v-model:visible="dialogVisible"
      :header="isEditing ? 'Edit Pengingat Tagihan' : 'Tambah Pengingat Tagihan'"
      modal
      :style="{ width: '480px' }"
      :dismissableMask="true"
    >
      <div class="space-y-4 pt-2">
        <!-- Nama tagihan -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Nama Tagihan <span class="text-red-400">*</span>
          </label>
          <InputText
            v-model="form.name"
            placeholder="Contoh: Listrik PLN, Wifi Indihome"
            class="w-full"
            :invalid="!!formErrors.name"
          />
          <small v-if="formErrors.name" class="text-red-400">{{ formErrors.name }}</small>
        </div>

        <!-- Perkiraan nominal -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Perkiraan Nominal
          </label>
          <InputNumber
            v-model="form.amount"
            mode="currency" currency="IDR" locale="id-ID"
            :minFractionDigits="0" :maxFractionDigits="0"
            class="w-full"
            placeholder="Opsional"
          />
          <small class="text-surface-400">Bisa berubah tiap bulan, isi perkiraan saja.</small>
        </div>

        <!-- Tanggal jatuh tempo & hari pengingat -->
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
              Tanggal Jatuh Tempo <span class="text-red-400">*</span>
            </label>
            <InputNumber
              v-model="form.due_day"
              :min="1" :max="31"
              :useGrouping="false"
              class="w-full"
              placeholder="1-31"
              :invalid="!!formErrors.due_day"
            />
            <small v-if="formErrors.due_day" class="text-red-400">{{ formErrors.due_day }}</small>
          </div>
          <div>
            <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
              Ingatkan (hari sebelum)
            </label>
            <InputNumber
              v-model="form.remind_days_before"
              :min="1" :max="30"
              :useGrouping="false"
              class="w-full"
              placeholder="Default: 3"
            />
          </div>
        </div>

        <!-- Wallet terkait -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Dompet Terkait
          </label>
          <Select
            v-model="form.wallet_id"
            :options="walletOptions"
            optionLabel="name"
            optionValue="id"
            placeholder="Opsional — tagihan dibayar dari dompet mana?"
            class="w-full"
            showClear
          />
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
 * SCRIPT SETUP — Logic Halaman Bill Reminders
 * ==========================================================================
 */

import { ref, onMounted, watch } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import { useAuthStore } from '@/stores/auth';
import { useFormatCurrency } from '@/composables/useFormatCurrency';
import { billReminderApi } from '@/api/billReminder';
import { walletApi } from '@/api/wallet';

// PrimeVue components
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import Dialog from 'primevue/dialog';
import Toast from 'primevue/toast';
import ConfirmDialog from 'primevue/confirmdialog';

// ==================== COMPOSABLES & STORES ====================

const toast = useToast();
const confirm = useConfirm();
const authStore = useAuthStore();
const { formatCurrency } = useFormatCurrency();

// ==================== STATE ====================

const reminders = ref([]);
const loading = ref(false);
const noFamily = ref(false);

// Filter
const filterActive = ref(null);

// Dialog
const dialogVisible = ref(false);
const isEditing = ref(false);
const editingId = ref(null);
const submitting = ref(false);
const formErrors = ref({});

// Form data
const form = ref(getDefaultForm());

// Wallet options
const walletOptions = ref([]);

// ==================== OPTIONS ====================

const activeOptions = [
    { label: 'Aktif', value: '1' },
    { label: 'Nonaktif', value: '0' },
];

// ==================== HELPERS ====================

function getDefaultForm() {
    return {
        name: '',
        amount: null,
        due_day: null,
        remind_days_before: 3,
        wallet_id: null,
    };
}

// ==================== FETCH DATA ====================

async function fetchReminders() {
    loading.value = true;
    noFamily.value = false;
    try {
        const params = {};
        if (filterActive.value !== null) params.is_active = filterActive.value;

        const { data } = await billReminderApi.index(params);
        reminders.value = data.data;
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
        name: item.name,
        amount: item.amount ? parseFloat(item.amount) : null,
        due_day: item.due_day,
        remind_days_before: item.remind_days_before,
        wallet_id: item.wallet_id,
    };
    formErrors.value = {};
    dialogVisible.value = true;
}

async function submitForm() {
    submitting.value = true;
    formErrors.value = {};
    try {
        if (isEditing.value) {
            await billReminderApi.update(editingId.value, form.value);
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Pengingat tagihan diupdate.', life: 3000 });
        } else {
            await billReminderApi.store(form.value);
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Pengingat tagihan dibuat.', life: 3000 });
        }
        dialogVisible.value = false;
        fetchReminders();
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
        await billReminderApi.toggle(item.id);
        toast.add({ severity: 'success', summary: 'Berhasil', detail: `"${item.name}" ${item.is_active ? 'dinonaktifkan' : 'diaktifkan'}.`, life: 3000 });
        fetchReminders();
    } catch {
        toast.add({ severity: 'error', summary: 'Error', detail: 'Gagal mengubah status.', life: 3000 });
    }
}

function confirmDelete(item) {
    confirm.require({
        message: `Yakin ingin menghapus "${item.name}"? Aksi ini tidak bisa dibatalkan.`,
        header: 'Hapus Pengingat Tagihan',
        icon: 'pi pi-trash',
        acceptLabel: 'Ya, Hapus',
        rejectLabel: 'Batal',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await billReminderApi.destroy(item.id);
                toast.add({ severity: 'success', summary: 'Berhasil', detail: `"${item.name}" berhasil dihapus.`, life: 3000 });
                fetchReminders();
            } catch {
                toast.add({ severity: 'error', summary: 'Error', detail: 'Gagal menghapus.', life: 3000 });
            }
        },
    });
}

// ==================== WATCHERS ====================

watch(filterActive, () => {
    fetchReminders();
});

// ==================== LIFECYCLE ====================

onMounted(() => {
    fetchReminders();
    fetchWallets();
});
</script>
