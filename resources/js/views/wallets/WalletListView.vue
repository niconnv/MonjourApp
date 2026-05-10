<!--
  ==========================================================================
  WalletListView — Halaman Daftar & Kelola Dompet Keluarga
  ==========================================================================

  Halaman ini menampilkan semua wallet (dompet/kantong) milik keluarga.
  Setiap wallet punya budget bulanan, dan bisa di-override per bulan.

  FITUR:
  1. Daftar wallet dalam bentuk kartu (card grid)
  2. Filter: tipe (regular/savings), status aktif, pinned
  3. Toggle pin — wallet favorit tampil di atas
  4. Tambah/Edit wallet via dialog (admin only)
  5. Soft delete → trash → restore / hapus permanen
  6. Budget override per bulan via dialog khusus
  7. Progress bar visual: persentase budget terpakai

  AKSES:
  - Semua anggota bisa melihat daftar wallet dan toggle pin
  - Hanya admin yang bisa CRUD (tambah, edit, hapus, restore)
  - Hanya admin yang bisa mengatur budget override

  LAYOUT:
  - Desktop: grid 3 kolom
  - Tablet: grid 2 kolom
  - Mobile: 1 kolom
-->

<template>
  <div class="space-y-6">

    <!-- ============================================================== -->
    <!-- HEADER — Judul + Tombol Tambah + Filter                       -->
    <!-- ============================================================== -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-surface-800 dark:text-surface-100">
          Dompet
        </h1>
        <p class="text-sm text-surface-500 dark:text-surface-400 mt-1">
          Kelola kantong keuangan keluargamu
        </p>
      </div>

      <div class="flex items-center gap-2">
        <!-- Filter tipe wallet -->
        <Select
          v-model="filterType"
          :options="typeOptions"
          optionLabel="label"
          optionValue="value"
          placeholder="Semua Tipe"
          class="w-40"
          showClear
        />

        <!-- Toggle trash view -->
        <Button
          :icon="showTrash ? 'pi pi-inbox' : 'pi pi-trash'"
          :label="showTrash ? 'Aktif' : 'Trash'"
          :severity="showTrash ? 'primary' : 'secondary'"
          :outlined="!showTrash"
          size="small"
          @click="toggleTrashView"
        />

        <!-- Tombol Transfer Antar Wallet (admin & member, butuh minimal 2 wallet aktif) -->
        <Button
          v-if="canTransfer"
          icon="pi pi-arrow-right-arrow-left"
          label="Transfer"
          severity="help"
          size="small"
          @click="openTransferDialog()"
        />

        <!-- Tombol Tambah Wallet (Admin only) -->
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
    <!-- NO FAMILY STATE — User belum punya keluarga                   -->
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
        Kamu perlu bergabung dengan keluarga terlebih dahulu sebelum bisa mengelola dompet.
      </p>
      <Button
        icon="pi pi-users"
        label="Ke Halaman Keluarga"
        @click="$router.push({ name: 'family' })"
      />
    </div>

    <!-- ============================================================== -->
    <!-- LOADING STATE                                                  -->
    <!-- ============================================================== -->
    <div v-else-if="loading" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <!-- Skeleton cards saat loading -->
      <div
        v-for="i in 6"
        :key="i"
        class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 animate-pulse"
      >
        <div class="flex items-center gap-3 mb-4">
          <div class="w-10 h-10 rounded-xl bg-surface-200 dark:bg-surface-700" />
          <div class="flex-1 space-y-2">
            <div class="h-4 bg-surface-200 dark:bg-surface-700 rounded w-2/3" />
            <div class="h-3 bg-surface-200 dark:bg-surface-700 rounded w-1/3" />
          </div>
        </div>
        <div class="h-2 bg-surface-200 dark:bg-surface-700 rounded-full mb-3" />
        <div class="flex justify-between">
          <div class="h-3 bg-surface-200 dark:bg-surface-700 rounded w-1/4" />
          <div class="h-3 bg-surface-200 dark:bg-surface-700 rounded w-1/4" />
        </div>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- EMPTY STATE — Tidak ada wallet                                -->
    <!-- ============================================================== -->
    <div
      v-else-if="wallets.length === 0"
      class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-12 text-center"
    >
      <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center">
        <i :class="showTrash ? 'pi pi-trash' : 'pi pi-wallet'" class="text-2xl text-primary-500" />
      </div>
      <h3 class="text-lg font-semibold text-surface-700 dark:text-surface-200 mb-1">
        {{ showTrash ? 'Trash Kosong' : 'Belum Ada Dompet' }}
      </h3>
      <p class="text-sm text-surface-500 dark:text-surface-400 mb-4">
        {{ showTrash
          ? 'Tidak ada dompet yang dihapus.'
          : 'Buat dompet pertama untuk mulai mengatur keuangan keluarga.'
        }}
      </p>
      <Button
        v-if="!showTrash && authStore.isAdmin"
        icon="pi pi-plus"
        label="Buat Dompet Pertama"
        @click="openCreateDialog"
      />
    </div>

    <!-- ============================================================== -->
    <!-- WALLET CARDS GRID                                              -->
    <!-- ============================================================== -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
      <div
        v-for="wallet in wallets"
        :key="wallet.id"
        class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 overflow-hidden transition-all duration-200 hover:shadow-lg hover:shadow-surface-200/50 dark:hover:shadow-surface-950/50 group"
        :class="{ 'opacity-60': wallet.deleted_at }"
      >
        <!-- Header kartu: ikon + nama + aksi -->
        <div class="p-5 pb-0">
          <div class="flex items-start justify-between gap-2">
            <div class="flex items-center gap-3 min-w-0">
              <!-- Ikon wallet dengan warna -->
              <div
                class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                :style="{ backgroundColor: (wallet.color || '#6366f1') + '18' }"
              >
                <i
                  :class="wallet.icon || 'pi pi-wallet'"
                  class="text-lg"
                  :style="{ color: wallet.color || '#6366f1' }"
                />
              </div>

              <div class="min-w-0">
                <div class="flex items-center gap-1.5">
                  <h3 class="font-semibold text-surface-800 dark:text-surface-100 truncate">
                    {{ wallet.name }}
                  </h3>
                  <!-- Pin indicator -->
                  <i
                    v-if="wallet.is_pinned"
                    class="pi pi-star-fill text-xs text-amber-400"
                    v-tooltip.top="'Wallet favorit'"
                  />
                </div>
                <!-- Tipe badge -->
                <Tag
                  :value="wallet.type === 'savings' ? 'Tabungan' : 'Regular'"
                  :severity="wallet.type === 'savings' ? 'info' : 'secondary'"
                  class="!text-[10px] !py-0 !px-1.5"
                />
              </div>
            </div>

            <!-- Menu aksi (muncul saat hover / selalu di mobile) -->
            <div class="flex items-center gap-0.5 opacity-100 sm:opacity-0 group-hover:opacity-100 transition-opacity">
              <!-- Pin toggle (semua anggota) -->
              <Button
                :icon="wallet.is_pinned ? 'pi pi-star-fill' : 'pi pi-star'"
                text
                rounded
                size="small"
                :class="wallet.is_pinned ? 'text-amber-400' : 'text-surface-400'"
                v-tooltip.top="wallet.is_pinned ? 'Lepas pin' : 'Pin ke atas'"
                @click="handleTogglePin(wallet)"
              />

              <!-- Chart histori saldo — semua anggota boleh lihat -->
              <Button
                v-if="!wallet.deleted_at"
                icon="pi pi-chart-line"
                text
                rounded
                size="small"
                class="text-surface-400 hover:!text-indigo-500"
                v-tooltip.top="'Histori saldo'"
                @click="openBalanceHistoryDialog(wallet)"
              />

              <!-- Edit & hapus (admin only, hanya wallet aktif) -->
              <template v-if="authStore.isAdmin && !wallet.deleted_at">
                <Button
                  icon="pi pi-pencil"
                  text
                  rounded
                  size="small"
                  class="text-surface-400"
                  v-tooltip.top="'Edit dompet'"
                  @click="openEditDialog(wallet)"
                />
                <Button
                  icon="pi pi-trash"
                  text
                  rounded
                  size="small"
                  class="text-surface-400 hover:!text-red-500"
                  v-tooltip.top="'Hapus ke trash'"
                  @click="confirmDelete(wallet)"
                />
              </template>

              <!-- Restore & Force Delete (admin only, wallet di trash) -->
              <template v-if="authStore.isAdmin && wallet.deleted_at">
                <Button
                  icon="pi pi-replay"
                  text
                  rounded
                  size="small"
                  class="text-green-500"
                  v-tooltip.top="'Restore'"
                  @click="handleRestore(wallet)"
                />
                <Button
                  icon="pi pi-times-circle"
                  text
                  rounded
                  size="small"
                  class="text-red-500"
                  v-tooltip.top="'Hapus permanen'"
                  @click="confirmForceDelete(wallet)"
                />
              </template>
            </div>
          </div>

          <!-- Deskripsi (jika ada) -->
          <p
            v-if="wallet.description"
            class="text-xs text-surface-400 dark:text-surface-500 mt-2 line-clamp-2"
          >
            {{ wallet.description }}
          </p>

          <!-- ============================================================ -->
          <!-- Saldo Kumulatif (mirip rekening bank)                        -->
          <!-- ============================================================ -->
          <!--
            Menampilkan saldo wallet secara kumulatif (all-time):
            initial_balance + income + transfer_in - expense - transfer_out.
            Ini saldo REAL yang user punya di kantong ini saat ini, bukan
            cuma bulan berjalan.
          -->
          <div class="mt-3 p-3 rounded-xl bg-gradient-to-br from-surface-50 to-surface-100 dark:from-surface-800 dark:to-surface-800/50">
            <p class="text-[10px] uppercase tracking-wide text-surface-500 dark:text-surface-400 font-medium">
              Saldo
            </p>
            <!--
              Saldo dijaga agar selalu >= 0 oleh backend (validasi expense & transfer).
              Jadi tidak perlu styling khusus untuk kondisi minus — jika ternyata minus
              karena bug, tetap ditampilkan merah supaya terlihat jelas oleh user/admin.
            -->
            <p
              class="text-xl font-bold tabular-nums"
              :class="(wallet.balance ?? 0) < 0 ? 'text-red-500' : 'text-surface-800 dark:text-surface-100'"
            >
              {{ formatCurrency(wallet.balance ?? 0) }}
            </p>
          </div>
        </div>

        <!-- ============================================================ -->
        <!-- Bagian Budget — Progress bar + angka                        -->
        <!-- ============================================================ -->
        <div class="p-5 pt-4">
          <!-- Khusus wallet regular: tampilkan progress budget -->
          <template v-if="wallet.type === 'regular' && wallet.current_month">
            <!-- Label budget bulan ini -->
            <div class="flex items-center justify-between text-xs mb-2">
              <span class="text-surface-500 dark:text-surface-400">
                Budget bulan ini
                <i
                  v-if="wallet.current_month.is_override"
                  class="pi pi-bolt text-amber-500 ml-1"
                  v-tooltip.top="'Budget override (bukan default)'"
                />
              </span>
              <span class="font-medium" :class="budgetPercentageColor(wallet.current_month.percentage)">
                {{ wallet.current_month.percentage }}%
              </span>
            </div>

            <!-- Progress bar -->
            <div class="w-full h-2 bg-surface-100 dark:bg-surface-800 rounded-full overflow-hidden mb-3">
              <div
                class="h-full rounded-full transition-all duration-500"
                :class="budgetBarColor(wallet.current_month.percentage)"
                :style="{ width: Math.min(wallet.current_month.percentage, 100) + '%' }"
              />
            </div>

            <!-- Angka: terpakai / budget -->
            <div class="flex items-center justify-between text-xs">
              <span class="text-surface-500 dark:text-surface-400">
                Terpakai: <span class="font-medium text-surface-700 dark:text-surface-300">{{ formatCurrency(wallet.current_month.spent) }}</span>
              </span>
              <span class="text-surface-500 dark:text-surface-400">
                dari {{ formatCurrency(wallet.current_month.budget) }}
              </span>
            </div>

            <!-- Sisa budget -->
            <div class="mt-1 text-xs">
              <span class="text-surface-500 dark:text-surface-400">
                Sisa:
                <span
                  class="font-semibold"
                  :class="wallet.current_month.remaining >= 0 ? 'text-green-500' : 'text-red-500'"
                >
                  {{ formatCurrency(wallet.current_month.remaining) }}
                </span>
              </span>
            </div>
          </template>

          <!-- Khusus wallet savings: tampilkan target tabungan -->
          <template v-else-if="wallet.type === 'savings'">
            <div class="flex items-center justify-between text-xs mb-2">
              <span class="text-surface-500 dark:text-surface-400">Target tabungan</span>
            </div>
            <p class="text-lg font-bold text-primary-500">
              {{ wallet.savings_target ? formatCurrency(wallet.savings_target) : 'Belum diset' }}
            </p>
            <!-- Income bulan ini untuk savings -->
            <div v-if="wallet.current_month" class="mt-2 text-xs text-surface-500 dark:text-surface-400">
              Pemasukan bulan ini:
              <span class="font-medium text-green-500">
                {{ formatCurrency(wallet.current_month.income) }}
              </span>
            </div>
          </template>
        </div>

        <!-- Footer: budget management (admin only, wallet aktif) -->
        <div
          v-if="authStore.isAdmin && !wallet.deleted_at && wallet.type === 'regular'"
          class="px-5 pb-4"
        >
          <Button
            icon="pi pi-sliders-h"
            label="Atur Budget"
            size="small"
            text
            class="w-full !justify-center"
            @click="openBudgetDialog(wallet)"
          />
        </div>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- DIALOG: Tambah / Edit Wallet                                   -->
    <!-- ============================================================== -->
    <Dialog
      v-model:visible="walletDialogVisible"
      :header="isEditing ? 'Edit Dompet' : 'Tambah Dompet Baru'"
      modal
      :style="{ width: '480px' }"
      :dismissableMask="true"
    >
      <div class="space-y-4 pt-2">
        <!-- Nama wallet -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Nama Dompet <span class="text-red-400">*</span>
          </label>
          <InputText
            v-model="walletForm.name"
            placeholder="Contoh: Makan, Transport, Dana Darurat"
            class="w-full"
            :invalid="!!formErrors.name"
          />
          <small v-if="formErrors.name" class="text-red-400">{{ formErrors.name }}</small>
        </div>

        <!-- Tipe wallet -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Tipe Dompet <span class="text-red-400">*</span>
          </label>
          <div class="flex gap-3">
            <div
              v-for="opt in [
                { value: 'regular', label: 'Regular', desc: 'Pengeluaran bulanan', icon: 'pi pi-wallet' },
                { value: 'savings', label: 'Tabungan', desc: 'Simpanan & target', icon: 'pi pi-piggy-bank' }
              ]"
              :key="opt.value"
              class="flex-1 p-3 rounded-xl border-2 cursor-pointer transition-all"
              :class="walletForm.type === opt.value
                ? 'border-primary-500 bg-primary-50 dark:bg-primary-500/10'
                : 'border-surface-200 dark:border-surface-700 hover:border-surface-300 dark:hover:border-surface-600'"
              @click="walletForm.type = opt.value"
            >
              <i :class="[opt.icon, 'text-lg mb-1', walletForm.type === opt.value ? 'text-primary-500' : 'text-surface-400']" />
              <p class="text-sm font-medium text-surface-800 dark:text-surface-100">{{ opt.label }}</p>
              <p class="text-xs text-surface-500">{{ opt.desc }}</p>
            </div>
          </div>
        </div>

        <!-- Budget default (wajib untuk regular) -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Budget Bulanan Default <span v-if="walletForm.type === 'regular'" class="text-red-400">*</span>
          </label>
          <InputNumber
            v-model="walletForm.default_budget"
            mode="currency"
            currency="IDR"
            locale="id-ID"
            :minFractionDigits="0"
            :maxFractionDigits="0"
            class="w-full"
            placeholder="Contoh: 2.000.000"
            :invalid="!!formErrors.default_budget"
          />
          <small v-if="formErrors.default_budget" class="text-red-400">{{ formErrors.default_budget }}</small>
        </div>

        <!-- Saldo Awal — mirip saldo pembuka rekening bank -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Saldo Awal
            <span class="text-xs text-surface-400 font-normal">(opsional)</span>
          </label>
          <InputNumber
            v-model="walletForm.initial_balance"
            mode="currency"
            currency="IDR"
            locale="id-ID"
            :minFractionDigits="0"
            :maxFractionDigits="0"
            class="w-full"
            placeholder="0"
            :invalid="!!formErrors.initial_balance"
          />
          <small class="text-xs text-surface-400">
            Isi dengan saldo yang sudah ada di dompet ini sebelum mulai pakai aplikasi.
            Saldo total akan dihitung: saldo awal + pemasukan + transfer masuk − pengeluaran − transfer keluar.
          </small>
          <small v-if="formErrors.initial_balance" class="block text-red-400">{{ formErrors.initial_balance }}</small>
        </div>

        <!-- Target tabungan (hanya untuk savings) -->
        <div v-if="walletForm.type === 'savings'">
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Target Tabungan
          </label>
          <InputNumber
            v-model="walletForm.savings_target"
            mode="currency"
            currency="IDR"
            locale="id-ID"
            :minFractionDigits="0"
            :maxFractionDigits="0"
            class="w-full"
            placeholder="Contoh: 50.000.000"
          />
        </div>

        <!-- Warna & Ikon (satu baris) -->
        <div class="grid grid-cols-2 gap-3">
          <!-- Warna -->
          <div>
            <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
              Warna
            </label>
            <div class="flex items-center gap-2">
              <input
                type="color"
                v-model="walletForm.color"
                class="w-10 h-10 rounded-lg border border-surface-200 dark:border-surface-700 cursor-pointer"
              />
              <InputText
                v-model="walletForm.color"
                placeholder="#6366f1"
                class="flex-1"
                maxlength="7"
              />
            </div>
          </div>

          <!-- Ikon -->
          <div>
            <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
              Ikon
            </label>
            <Select
              v-model="walletForm.icon"
              :options="iconOptions"
              optionLabel="label"
              optionValue="value"
              placeholder="Pilih ikon"
              class="w-full"
            >
              <template #option="{ option }">
                <div class="flex items-center gap-2">
                  <i :class="option.value" />
                  <span>{{ option.label }}</span>
                </div>
              </template>
              <template #value="{ value }">
                <div v-if="value" class="flex items-center gap-2">
                  <i :class="value" />
                  <span>{{ iconOptions.find(o => o.value === value)?.label }}</span>
                </div>
              </template>
            </Select>
          </div>
        </div>

        <!-- Alert threshold -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Alert saat budget terpakai (%)
          </label>
          <div class="flex items-center gap-3">
            <Slider
              v-model="walletForm.alert_threshold"
              :min="1"
              :max="100"
              class="flex-1"
            />
            <span class="text-sm font-medium text-surface-700 dark:text-surface-300 w-10 text-right">
              {{ walletForm.alert_threshold }}%
            </span>
          </div>
        </div>

        <!-- Deskripsi -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Deskripsi
          </label>
          <Textarea
            v-model="walletForm.description"
            placeholder="Keterangan singkat tentang dompet ini..."
            rows="2"
            class="w-full"
            :maxlength="500"
          />
        </div>

        <!-- Status aktif (hanya saat edit) -->
        <div v-if="isEditing" class="flex items-center justify-between p-3 rounded-xl bg-surface-50 dark:bg-surface-800">
          <div>
            <p class="text-sm font-medium text-surface-700 dark:text-surface-300">Status Aktif</p>
            <p class="text-xs text-surface-500">Nonaktifkan untuk menyembunyikan dari daftar utama</p>
          </div>
          <ToggleSwitch v-model="walletForm.is_active" />
        </div>
      </div>

      <!-- Footer dialog -->
      <template #footer>
        <Button
          label="Batal"
          severity="secondary"
          text
          @click="walletDialogVisible = false"
        />
        <Button
          :label="isEditing ? 'Simpan' : 'Buat Dompet'"
          :icon="isEditing ? 'pi pi-check' : 'pi pi-plus'"
          :loading="submitting"
          @click="submitWalletForm"
        />
      </template>
    </Dialog>

    <!-- ============================================================== -->
    <!-- DIALOG: Atur Budget Override Per Bulan                         -->
    <!-- ============================================================== -->
    <Dialog
      v-model:visible="budgetDialogVisible"
      :header="'Budget — ' + (selectedWallet?.name || '')"
      modal
      :style="{ width: '520px' }"
      :dismissableMask="true"
    >
      <div class="space-y-4 pt-2">
        <!-- Info default budget -->
        <div class="flex items-center gap-3 p-3 rounded-xl bg-surface-50 dark:bg-surface-800">
          <i class="pi pi-info-circle text-primary-500" />
          <div class="text-sm">
            <span class="text-surface-500 dark:text-surface-400">Budget default:</span>
            <span class="font-semibold text-surface-800 dark:text-surface-100 ml-1">
              {{ formatCurrency(selectedWallet?.default_budget || 0) }}
            </span>
            <span class="text-surface-400 text-xs ml-1">/bulan</span>
          </div>
        </div>

        <!-- Form set budget baru -->
        <div class="p-4 rounded-xl border border-surface-200 dark:border-surface-700">
          <h4 class="text-sm font-semibold text-surface-700 dark:text-surface-300 mb-3">
            Set Budget Override
          </h4>
          <div class="grid grid-cols-3 gap-3 mb-3">
            <!-- Bulan -->
            <div>
              <label class="block text-xs text-surface-500 mb-1">Bulan</label>
              <Select
                v-model="budgetForm.month"
                :options="monthOptions"
                optionLabel="label"
                optionValue="value"
                class="w-full"
              />
            </div>
            <!-- Tahun -->
            <div>
              <label class="block text-xs text-surface-500 mb-1">Tahun</label>
              <InputNumber
                v-model="budgetForm.year"
                :useGrouping="false"
                :min="2020"
                :max="2099"
                class="w-full"
              />
            </div>
            <!-- Amount -->
            <div>
              <label class="block text-xs text-surface-500 mb-1">Jumlah</label>
              <InputNumber
                v-model="budgetForm.amount"
                mode="currency"
                currency="IDR"
                locale="id-ID"
                :minFractionDigits="0"
                :maxFractionDigits="0"
                class="w-full"
              />
            </div>
          </div>
          <Button
            icon="pi pi-check"
            label="Set Budget"
            size="small"
            :loading="budgetSubmitting"
            @click="submitBudgetOverride"
            class="w-full"
          />
        </div>

        <!-- Daftar budget override yang sudah ada -->
        <div>
          <h4 class="text-sm font-semibold text-surface-700 dark:text-surface-300 mb-2">
            Budget Override Aktif
          </h4>

          <div v-if="budgetLoading" class="text-center py-4">
            <i class="pi pi-spin pi-spinner text-primary-500" />
          </div>

          <div v-else-if="budgetList.length === 0" class="text-center py-4 text-sm text-surface-400">
            Belum ada budget override. Semua bulan menggunakan budget default.
          </div>

          <div v-else class="space-y-2 max-h-60 overflow-y-auto">
            <div
              v-for="budget in budgetList"
              :key="budget.id"
              class="flex items-center justify-between p-3 rounded-xl bg-surface-50 dark:bg-surface-800"
            >
              <div>
                <p class="text-sm font-medium text-surface-700 dark:text-surface-300">
                  {{ budget.label }}
                </p>
                <p class="text-xs text-surface-500">
                  {{ formatCurrency(budget.amount) }}
                </p>
              </div>
              <Button
                icon="pi pi-times"
                text
                rounded
                size="small"
                severity="danger"
                v-tooltip.top="'Reset ke default'"
                @click="handleDeleteBudget(budget)"
              />
            </div>
          </div>
        </div>
      </div>
    </Dialog>

    <!-- ============================================================== -->
    <!-- DIALOG: Transfer Antar Wallet                                  -->
    <!-- ============================================================== -->
    <!--
      Dialog ini untuk memindahkan uang dari 1 wallet ke wallet lain.
      Backend akan otomatis:
      - Mengurangi saldo wallet asal (membuat record transfer_out)
      - Menambah saldo wallet tujuan (membuat record transfer_in)
      - Keduanya dicatat dengan transfer_group_id yang sama untuk
        memudahkan tracking dan cascade delete.
    -->
    <Dialog
      v-model:visible="transferDialogVisible"
      header="Transfer Antar Dompet"
      modal
      :style="{ width: '520px' }"
      :dismissableMask="true"
    >
      <div class="space-y-4 pt-2">
        <!-- Info penjelasan singkat -->
        <div class="flex items-start gap-3 p-3 rounded-xl bg-primary-50 dark:bg-primary-500/10">
          <i class="pi pi-info-circle text-primary-500 mt-0.5" />
          <p class="text-xs text-surface-600 dark:text-surface-300">
            Pindahkan uang dari satu dompet ke dompet lain. Saldo dompet asal akan
            berkurang, dompet tujuan bertambah. Transfer tidak dihitung sebagai
            pemasukan/pengeluaran keluarga.
          </p>
        </div>

        <!-- Dari & Ke wallet (dua kolom) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <!-- Wallet Asal -->
          <div>
            <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
              Dari Dompet <span class="text-red-400">*</span>
            </label>
            <Select
              v-model="transferForm.from_wallet_id"
              :options="transferableWallets"
              optionLabel="name"
              optionValue="id"
              placeholder="Pilih dompet asal"
              class="w-full"
              :invalid="!!transferFormErrors.from_wallet_id"
            >
              <!-- Render custom item dengan ikon & warna wallet -->
              <template #option="{ option }">
                <div class="flex items-center gap-2">
                  <i :class="option.icon || 'pi pi-wallet'" :style="{ color: option.color || '#6366f1' }" />
                  <span>{{ option.name }}</span>
                </div>
              </template>
              <template #value="{ value }">
                <div v-if="value" class="flex items-center gap-2">
                  <i
                    :class="transferableWallets.find(w => w.id === value)?.icon || 'pi pi-wallet'"
                    :style="{ color: transferableWallets.find(w => w.id === value)?.color || '#6366f1' }"
                  />
                  <span>{{ transferableWallets.find(w => w.id === value)?.name }}</span>
                </div>
                <span v-else class="text-surface-400">Pilih dompet asal</span>
              </template>
            </Select>
            <small v-if="transferFormErrors.from_wallet_id" class="text-red-400">
              {{ transferFormErrors.from_wallet_id }}
            </small>
          </div>

          <!-- Wallet Tujuan -->
          <div>
            <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
              Ke Dompet <span class="text-red-400">*</span>
            </label>
            <Select
              v-model="transferForm.to_wallet_id"
              :options="transferableWallets.filter(w => w.id !== transferForm.from_wallet_id)"
              optionLabel="name"
              optionValue="id"
              placeholder="Pilih dompet tujuan"
              class="w-full"
              :invalid="!!transferFormErrors.to_wallet_id"
            >
              <template #option="{ option }">
                <div class="flex items-center gap-2">
                  <i :class="option.icon || 'pi pi-wallet'" :style="{ color: option.color || '#6366f1' }" />
                  <span>{{ option.name }}</span>
                </div>
              </template>
              <template #value="{ value }">
                <div v-if="value" class="flex items-center gap-2">
                  <i
                    :class="transferableWallets.find(w => w.id === value)?.icon || 'pi pi-wallet'"
                    :style="{ color: transferableWallets.find(w => w.id === value)?.color || '#6366f1' }"
                  />
                  <span>{{ transferableWallets.find(w => w.id === value)?.name }}</span>
                </div>
                <span v-else class="text-surface-400">Pilih dompet tujuan</span>
              </template>
            </Select>
            <small v-if="transferFormErrors.to_wallet_id" class="text-red-400">
              {{ transferFormErrors.to_wallet_id }}
            </small>
          </div>
        </div>

        <!-- Info saldo wallet asal (muncul setelah wallet asal dipilih) -->
        <div
          v-if="fromWalletBalance !== null"
          class="flex items-center justify-between p-3 rounded-xl bg-surface-50 dark:bg-surface-800 text-sm"
        >
          <span class="text-surface-500 dark:text-surface-400">Saldo dompet asal:</span>
          <span class="font-semibold tabular-nums" :class="fromWalletBalance > 0 ? 'text-green-500' : 'text-surface-400'">
            {{ formatCurrency(fromWalletBalance) }}
          </span>
        </div>

        <!-- Jumlah transfer -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Jumlah Transfer <span class="text-red-400">*</span>
          </label>
          <InputNumber
            v-model="transferForm.amount"
            mode="currency"
            currency="IDR"
            locale="id-ID"
            :minFractionDigits="0"
            :maxFractionDigits="0"
            class="w-full"
            placeholder="Contoh: 500.000"
            :invalid="!!transferFormErrors.amount || transferExceedsBalance"
          />
          <small v-if="transferFormErrors.amount" class="text-red-400">
            {{ transferFormErrors.amount }}
          </small>
          <!-- Warning realtime jika jumlah melebihi saldo -->
          <small
            v-else-if="transferExceedsBalance"
            class="text-red-400 flex items-center gap-1 mt-1"
          >
            <i class="pi pi-exclamation-circle" />
            Jumlah melebihi saldo dompet asal.
          </small>
        </div>

        <!-- Keterangan (wajib) -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Keterangan <span class="text-red-400">*</span>
          </label>
          <InputText
            v-model="transferForm.description"
            placeholder="Contoh: Alokasi budget Makan bulan ini"
            class="w-full"
            :maxlength="255"
            :invalid="!!transferFormErrors.description"
          />
          <small v-if="transferFormErrors.description" class="text-red-400">
            {{ transferFormErrors.description }}
          </small>
        </div>

        <!-- Tanggal transfer -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Tanggal Transfer
          </label>
          <InputText
            v-model="transferForm.transaction_date"
            type="date"
            class="w-full"
          />
        </div>

        <!-- Catatan opsional -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
            Catatan (opsional)
          </label>
          <Textarea
            v-model="transferForm.note"
            placeholder="Detail tambahan tentang transfer ini..."
            rows="2"
            class="w-full"
            :maxlength="1000"
          />
        </div>
      </div>

      <!-- Footer dialog -->
      <template #footer>
        <Button
          label="Batal"
          severity="secondary"
          text
          @click="transferDialogVisible = false"
        />
        <Button
          label="Transfer Sekarang"
          icon="pi pi-arrow-right-arrow-left"
          severity="help"
          :loading="transferSubmitting"
          :disabled="transferExceedsBalance"
          @click="submitTransfer"
        />
      </template>
    </Dialog>

    <!-- ============================================================== -->
    <!-- Dialog: Histori Saldo (line chart)                             -->
    <!-- ============================================================== -->
    <!--
      Dialog menampilkan evolusi saldo wallet dari waktu ke waktu.
      Berguna terutama untuk wallet tabungan (melihat progress) atau
      untuk mendeteksi anomali di wallet reguler.
    -->
    <Dialog
      v-model:visible="balanceHistoryDialogVisible"
      :style="{ width: '720px' }"
      :modal="true"
      :dismissable-mask="true"
      class="mx-3"
    >
      <template #header>
        <div class="flex items-center gap-2">
          <i class="pi pi-chart-line text-indigo-500" />
          <span class="font-semibold text-surface-800 dark:text-surface-100">
            Histori Saldo — {{ balanceHistoryWallet?.name || '-' }}
          </span>
        </div>
      </template>

      <div class="space-y-4">
        <!-- Ringkasan: saldo awal periode & saldo saat ini -->
        <div v-if="balanceHistoryData" class="grid grid-cols-2 gap-3">
          <div class="rounded-lg bg-surface-100 dark:bg-surface-800 p-3">
            <p class="text-[10px] uppercase tracking-wide text-surface-500 dark:text-surface-400 font-medium">
              Saldo Awal Periode
            </p>
            <p class="text-lg font-semibold tabular-nums text-surface-800 dark:text-surface-100">
              {{ formatCurrency(balanceHistoryData.baseline) }}
            </p>
          </div>
          <div class="rounded-lg bg-surface-100 dark:bg-surface-800 p-3">
            <p class="text-[10px] uppercase tracking-wide text-surface-500 dark:text-surface-400 font-medium">
              Saldo Saat Ini
            </p>
            <p
              class="text-lg font-semibold tabular-nums"
              :class="(balanceHistoryData.current_balance ?? 0) < 0 ? 'text-red-500' : 'text-surface-800 dark:text-surface-100'"
            >
              {{ formatCurrency(balanceHistoryData.current_balance) }}
            </p>
          </div>
        </div>

        <!-- Pilihan periode -->
        <div class="flex flex-wrap items-center gap-2">
          <Button
            v-for="opt in balancePeriodOptions"
            :key="opt.value"
            :label="opt.label"
            size="small"
            :severity="balanceHistoryPeriod === opt.value ? 'primary' : 'secondary'"
            :outlined="balanceHistoryPeriod !== opt.value"
            @click="() => { balanceHistoryPeriod = opt.value; fetchBalanceHistory(); }"
          />
        </div>

        <!-- Area chart / loading / empty -->
        <div class="relative min-h-[280px]">
          <!-- Loading overlay -->
          <div
            v-if="balanceHistoryLoading"
            class="absolute inset-0 flex items-center justify-center bg-white/60 dark:bg-surface-900/60 z-10 rounded-lg"
          >
            <i class="pi pi-spin pi-spinner text-2xl text-primary-500" />
          </div>

          <!-- Empty state -->
          <div
            v-else-if="!balanceHistoryData || (balanceHistoryData.points?.length ?? 0) === 0"
            class="flex flex-col items-center justify-center min-h-[280px] text-surface-400 dark:text-surface-500"
          >
            <i class="pi pi-chart-line text-4xl mb-2 opacity-40" />
            <p class="text-sm">Belum ada data transaksi pada periode ini.</p>
          </div>

          <!-- Canvas chart -->
          <div v-else class="h-[280px]">
            <canvas ref="balanceChartRef" />
          </div>
        </div>
      </div>

      <template #footer>
        <Button
          label="Tutup"
          severity="secondary"
          text
          @click="balanceHistoryDialogVisible = false"
        />
      </template>
    </Dialog>

    <!-- ============================================================== -->
    <!-- Toast & Confirm Dialog (disediakan oleh PrimeVue)              -->
    <!-- ============================================================== -->
    <Toast position="top-right" />
    <ConfirmDialog />

  </div>
</template>

<script setup>
/**
 * ==========================================================================
 * SCRIPT SETUP — Logic Halaman Wallet
 * ==========================================================================
 *
 * KONSEP VUE 3 SCRIPT SETUP:
 * - Semua yang di-import atau dideklarasikan otomatis tersedia di template
 * - Tidak perlu export default, data(), methods(), dll
 * - ref() untuk state reaktif, computed() untuk data turunan
 * - onMounted() untuk kode yang jalan saat halaman pertama kali dibuka
 */

import { ref, onMounted, computed, nextTick, onBeforeUnmount } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import { useAuthStore } from '@/stores/auth';
import { useFormatCurrency } from '@/composables/useFormatCurrency';
import { walletApi } from '@/api/wallet';
import { transferApi } from '@/api/transfer';
import Chart from 'chart.js/auto';

// PrimeVue components (auto-import via unplugin atau manual import)
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Select from 'primevue/select';
import Tag from 'primevue/tag';
import Dialog from 'primevue/dialog';
import Textarea from 'primevue/textarea';
import Slider from 'primevue/slider';
import ToggleSwitch from 'primevue/toggleswitch';
import Toast from 'primevue/toast';
import ConfirmDialog from 'primevue/confirmdialog';

// ==================== COMPOSABLES & STORES ====================

const toast = useToast();
const confirm = useConfirm();
const authStore = useAuthStore();
const { formatCurrency } = useFormatCurrency();

// ==================== STATE ====================

/** Daftar wallet dari API */
const wallets = ref([]);

/** Loading state saat fetch data */
const loading = ref(false);

/** Flag jika user belum punya keluarga (403 dari middleware has-family) */
const noFamily = ref(false);

/** Flag menampilkan wallet yang sudah di-trash */
const showTrash = ref(false);

/** Filter tipe wallet (null = semua) */
const filterType = ref(null);

// ---- Wallet Form Dialog ----
const walletDialogVisible = ref(false);
const isEditing = ref(false);
const editingWalletId = ref(null);
const submitting = ref(false);
const formErrors = ref({});

/** Form data untuk tambah/edit wallet */
const walletForm = ref(getDefaultWalletForm());

// ---- Budget Dialog ----
const budgetDialogVisible = ref(false);
const selectedWallet = ref(null);
const budgetList = ref([]);
const budgetLoading = ref(false);
const budgetSubmitting = ref(false);

/** Form data untuk budget override */
const budgetForm = ref({
    month: new Date().getMonth() + 1, // Bulan sekarang (1-12)
    year: new Date().getFullYear(),
    amount: null,
});

// ---- Transfer Dialog (pindah uang antar wallet) ----
const transferDialogVisible = ref(false);
const transferSubmitting = ref(false);
const transferFormErrors = ref({});

/** Form data untuk transfer antar wallet */
const transferForm = ref(getDefaultTransferForm());

// ==================== STATE: BALANCE HISTORY (CHART) ====================
// State untuk dialog "Histori Saldo" — menampilkan line chart evolusi
// saldo wallet dari waktu ke waktu. Data diambil dari endpoint
// /wallets/{id}/balance-history (lihat WalletController@balanceHistory).
const balanceHistoryDialogVisible = ref(false);
const balanceHistoryLoading = ref(false);
const balanceHistoryWallet = ref(null);      // wallet yang sedang dilihat
const balanceHistoryPeriod = ref('30d');     // 7d | 30d | 90d | 1y | all
const balanceHistoryData = ref(null);        // response { points, baseline, ... }
const balanceChartRef = ref(null);           // ref ke <canvas>
let balanceChartInstance = null;             // instance chart.js (untuk destroy)

/** Opsi periode untuk Select */
const balancePeriodOptions = [
    { label: '7 Hari', value: '7d' },
    { label: '30 Hari', value: '30d' },
    { label: '90 Hari', value: '90d' },
    { label: '1 Tahun', value: '1y' },
    { label: 'Semua', value: 'all' },
];

/**
 * canTransfer — computed: apakah user boleh melakukan transfer.
 * Syarat: minimal 2 wallet aktif (bukan di trash) dan user punya akses
 * (admin atau member — middleware di backend juga memvalidasi).
 */
const canTransfer = computed(() => {
    if (showTrash.value) return false; // Di tampilan trash, tombol transfer disembunyikan
    const activeWallets = wallets.value.filter(w => !w.deleted_at && w.is_active);
    return activeWallets.length >= 2;
});

// ==================== OPTIONS DATA ====================

/** Opsi filter tipe wallet */
const typeOptions = [
    { label: 'Regular', value: 'regular' },
    { label: 'Tabungan', value: 'savings' },
];

/** Opsi ikon yang tersedia */
const iconOptions = [
    { label: 'Dompet', value: 'pi pi-wallet' },
    { label: 'Belanja', value: 'pi pi-shopping-cart' },
    { label: 'Mobil', value: 'pi pi-car' },
    { label: 'Rumah', value: 'pi pi-home' },
    { label: 'Listrik', value: 'pi pi-bolt' },
    { label: 'Kesehatan', value: 'pi pi-heart' },
    { label: 'Pendidikan', value: 'pi pi-graduation-cap' },
    { label: 'Hiburan', value: 'pi pi-ticket' },
    { label: 'Tabungan', value: 'pi pi-piggy-bank' },
    { label: 'Investasi', value: 'pi pi-chart-line' },
    { label: 'Hadiah', value: 'pi pi-gift' },
    { label: 'Bintang', value: 'pi pi-star' },
];

/** Opsi bulan (Januari - Desember) */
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

// ==================== LIFECYCLE ====================

/**
 * onMounted — dijalankan saat komponen pertama kali di-render.
 * Langsung fetch daftar wallet dari API.
 */
onMounted(() => {
    fetchWallets();
});

// ==================== METHODS: FETCH DATA ====================

/**
 * Ambil daftar wallet dari API.
 * Mengirim query parameters sesuai filter yang aktif.
 */
async function fetchWallets() {
    loading.value = true;
    try {
        const params = {};

        // Filter tipe wallet
        if (filterType.value) {
            params.type = filterType.value;
        }

        // Filter trash view
        if (showTrash.value) {
            params.trashed = 'only';
        }

        const response = await walletApi.index(params);
        wallets.value = response.data.data;
        noFamily.value = false;
    } catch (error) {
        // 403 = user belum punya keluarga (dari middleware has-family)
        if (error.response?.status === 403) {
            noFamily.value = true;
            return;
        }
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: 'Tidak dapat memuat daftar dompet.',
            life: 3000,
        });
    } finally {
        loading.value = false;
    }
}

// ==================== METHODS: WALLET CRUD ====================

/**
 * Default form kosong untuk tambah wallet baru.
 * Dipakai juga untuk me-reset form setelah submit.
 */
function getDefaultWalletForm() {
    return {
        name: '',
        type: 'regular',
        default_budget: null,
        // Saldo awal wallet — untuk input uang yang sudah ada sebelum pakai app
        initial_balance: 0,
        savings_target: null,
        color: '#6366f1',
        icon: 'pi pi-wallet',
        alert_threshold: 80,
        description: '',
        is_active: true,
    };
}

/** Buka dialog tambah wallet baru */
function openCreateDialog() {
    isEditing.value = false;
    editingWalletId.value = null;
    walletForm.value = getDefaultWalletForm();
    formErrors.value = {};
    walletDialogVisible.value = true;
}

/** Buka dialog edit wallet yang sudah ada */
function openEditDialog(wallet) {
    isEditing.value = true;
    editingWalletId.value = wallet.id;
    walletForm.value = {
        name: wallet.name,
        type: wallet.type,
        default_budget: wallet.default_budget,
        initial_balance: wallet.initial_balance ?? 0,
        savings_target: wallet.savings_target,
        color: wallet.color || '#6366f1',
        icon: wallet.icon || 'pi pi-wallet',
        alert_threshold: wallet.alert_threshold || 80,
        description: wallet.description || '',
        is_active: wallet.is_active,
    };
    formErrors.value = {};
    walletDialogVisible.value = true;
}

/**
 * Submit form tambah/edit wallet.
 * Jika isEditing = true → update, jika false → create baru.
 */
async function submitWalletForm() {
    formErrors.value = {};

    // Validasi client-side sederhana
    if (!walletForm.value.name.trim()) {
        formErrors.value.name = 'Nama dompet wajib diisi.';
        return;
    }
    if (walletForm.value.type === 'regular' && !walletForm.value.default_budget) {
        formErrors.value.default_budget = 'Budget bulanan wajib diisi untuk dompet regular.';
        return;
    }

    submitting.value = true;
    try {
        // Siapkan payload — hanya kirim field yang relevan
        const payload = {
            name: walletForm.value.name.trim(),
            type: walletForm.value.type,
            default_budget: walletForm.value.default_budget || 0,
            // Saldo awal wallet (rekening bank-style)
            initial_balance: walletForm.value.initial_balance ?? 0,
            color: walletForm.value.color,
            icon: walletForm.value.icon,
            alert_threshold: walletForm.value.alert_threshold,
            description: walletForm.value.description.trim() || null,
        };

        // Field khusus per tipe
        if (walletForm.value.type === 'savings') {
            payload.savings_target = walletForm.value.savings_target;
        }

        // Field tambahan saat edit
        if (isEditing.value) {
            payload.is_active = walletForm.value.is_active;
        }

        if (isEditing.value) {
            await walletApi.update(editingWalletId.value, payload);
            toast.add({
                severity: 'success',
                summary: 'Berhasil',
                detail: `Dompet "${payload.name}" berhasil diperbarui.`,
                life: 3000,
            });
        } else {
            await walletApi.store(payload);
            toast.add({
                severity: 'success',
                summary: 'Berhasil',
                detail: `Dompet "${payload.name}" berhasil dibuat.`,
                life: 3000,
            });
        }

        walletDialogVisible.value = false;
        fetchWallets(); // Refresh daftar
    } catch (error) {
        // Handle error validasi dari server (422)
        if (error.response?.status === 422) {
            const serverErrors = error.response.data.errors || {};
            // Map error pertama setiap field
            for (const [field, messages] of Object.entries(serverErrors)) {
                formErrors.value[field] = Array.isArray(messages) ? messages[0] : messages;
            }
        } else {
            toast.add({
                severity: 'error',
                summary: 'Gagal',
                detail: error.response?.data?.message || 'Terjadi kesalahan.',
                life: 3000,
            });
        }
    } finally {
        submitting.value = false;
    }
}

// ==================== METHODS: TOGGLE PIN ====================

/**
 * Toggle pin/unpin wallet.
 * Wallet yang di-pin tampil di posisi teratas daftar.
 */
async function handleTogglePin(wallet) {
    try {
        const response = await walletApi.togglePin(wallet.id);
        // Update state lokal tanpa perlu fetch ulang
        wallet.is_pinned = response.data.data.is_pinned;

        toast.add({
            severity: 'success',
            summary: wallet.is_pinned ? 'Di-pin' : 'Di-unpin',
            detail: response.data.message,
            life: 2000,
        });
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || 'Gagal mengubah pin.',
            life: 3000,
        });
    }
}

// ==================== METHODS: DELETE / RESTORE ====================

/** Konfirmasi soft delete (pindah ke trash) */
function confirmDelete(wallet) {
    confirm.require({
        message: `Dompet "${wallet.name}" akan dipindahkan ke trash. Kamu bisa me-restore nya nanti.`,
        header: 'Hapus Dompet?',
        icon: 'pi pi-trash',
        acceptLabel: 'Ya, Hapus',
        rejectLabel: 'Batal',
        acceptClass: 'p-button-danger',
        accept: () => handleDelete(wallet),
    });
}

/** Eksekusi soft delete */
async function handleDelete(wallet) {
    try {
        await walletApi.destroy(wallet.id);
        toast.add({
            severity: 'success',
            summary: 'Berhasil',
            detail: `Dompet "${wallet.name}" dipindahkan ke trash.`,
            life: 3000,
        });
        fetchWallets();
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || 'Gagal menghapus dompet.',
            life: 3000,
        });
    }
}

/** Restore wallet dari trash */
async function handleRestore(wallet) {
    try {
        await walletApi.restore(wallet.id);
        toast.add({
            severity: 'success',
            summary: 'Berhasil',
            detail: `Dompet "${wallet.name}" berhasil di-restore.`,
            life: 3000,
        });
        fetchWallets();
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || 'Gagal me-restore dompet.',
            life: 3000,
        });
    }
}

/** Konfirmasi hapus permanen */
function confirmForceDelete(wallet) {
    confirm.require({
        message: `PERINGATAN: Dompet "${wallet.name}" akan dihapus PERMANEN beserta semua data budget-nya. Aksi ini TIDAK bisa dibatalkan!`,
        header: 'Hapus Permanen?',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Ya, Hapus Permanen',
        rejectLabel: 'Batal',
        acceptClass: 'p-button-danger',
        accept: () => handleForceDelete(wallet),
    });
}

/** Eksekusi hapus permanen */
async function handleForceDelete(wallet) {
    try {
        await walletApi.forceDelete(wallet.id);
        toast.add({
            severity: 'warn',
            summary: 'Dihapus Permanen',
            detail: `Dompet "${wallet.name}" telah dihapus permanen.`,
            life: 4000,
        });
        fetchWallets();
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || 'Gagal menghapus permanen.',
            life: 3000,
        });
    }
}

// ==================== METHODS: TRASH VIEW ====================

/** Toggle antara tampilan wallet aktif dan trash */
function toggleTrashView() {
    showTrash.value = !showTrash.value;
    fetchWallets();
}

// ==================== METHODS: BUDGET OVERRIDE ====================

/** Buka dialog budget override untuk wallet tertentu */
async function openBudgetDialog(wallet) {
    selectedWallet.value = wallet;
    budgetForm.value = {
        month: new Date().getMonth() + 1,
        year: new Date().getFullYear(),
        amount: null,
    };
    budgetDialogVisible.value = true;
    await fetchBudgets(wallet.id);
}

/** Ambil daftar budget override untuk wallet tertentu */
async function fetchBudgets(walletId) {
    budgetLoading.value = true;
    try {
        const response = await walletApi.getBudgets(walletId);
        budgetList.value = response.data.data.budgets;
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: 'Tidak dapat memuat data budget.',
            life: 3000,
        });
    } finally {
        budgetLoading.value = false;
    }
}

/** Submit budget override baru */
async function submitBudgetOverride() {
    if (!budgetForm.value.amount) {
        toast.add({
            severity: 'warn',
            summary: 'Perhatian',
            detail: 'Jumlah budget wajib diisi.',
            life: 3000,
        });
        return;
    }

    budgetSubmitting.value = true;
    try {
        const { month, year, amount } = budgetForm.value;
        await walletApi.upsertBudget(selectedWallet.value.id, year, month, amount);

        toast.add({
            severity: 'success',
            summary: 'Berhasil',
            detail: 'Budget override berhasil diset.',
            life: 3000,
        });

        // Refresh daftar budget dan wallet cards
        await fetchBudgets(selectedWallet.value.id);
        fetchWallets();
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || 'Gagal menyimpan budget.',
            life: 3000,
        });
    } finally {
        budgetSubmitting.value = false;
    }
}

/** Hapus budget override (reset ke default) */
async function handleDeleteBudget(budget) {
    try {
        await walletApi.deleteBudget(selectedWallet.value.id, budget.year, budget.month);

        toast.add({
            severity: 'success',
            summary: 'Berhasil',
            detail: `Budget ${budget.label} di-reset ke default.`,
            life: 3000,
        });

        // Refresh daftar budget dan wallet cards
        await fetchBudgets(selectedWallet.value.id);
        fetchWallets();
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || 'Gagal menghapus budget.',
            life: 3000,
        });
    }
}

// ==================== METHODS: TRANSFER ANTAR WALLET ====================

/**
 * Default form kosong untuk transfer baru.
 * Dipakai juga untuk me-reset form setelah submit.
 */
function getDefaultTransferForm() {
    // Format tanggal hari ini: YYYY-MM-DD
    const today = new Date().toISOString().slice(0, 10);
    return {
        from_wallet_id: null,
        to_wallet_id: null,
        amount: null,
        description: '',
        note: '',
        transaction_date: today,
    };
}

// ==================== METHODS: BALANCE HISTORY ====================

/**
 * Buka dialog histori saldo untuk wallet tertentu.
 * Langsung fetch data periode default (30 hari).
 */
async function openBalanceHistoryDialog(wallet) {
    balanceHistoryWallet.value = wallet;
    balanceHistoryPeriod.value = '30d';
    balanceHistoryData.value = null;
    balanceHistoryDialogVisible.value = true;
    await fetchBalanceHistory();
}

/**
 * Fetch data histori saldo dari API sesuai wallet & periode terpilih,
 * lalu render chart di <canvas>.
 *
 * Catatan: renderBalanceChart() dipanggil setelah nextTick() supaya
 * canvas benar-benar ada di DOM (dialog tidak render isinya sebelum
 * visible=true + component tree di-update).
 */
async function fetchBalanceHistory() {
    if (!balanceHistoryWallet.value) return;
    balanceHistoryLoading.value = true;
    try {
        const { data } = await walletApi.getBalanceHistory(
            balanceHistoryWallet.value.id,
            { period: balanceHistoryPeriod.value }
        );
        balanceHistoryData.value = data.data;
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || 'Tidak dapat memuat histori saldo.',
            life: 3000,
        });
        balanceHistoryData.value = null;
    } finally {
        balanceHistoryLoading.value = false;
        await nextTick();
        renderBalanceChart();
    }
}

/**
 * Render line chart saldo memakai chart.js.
 * Dipanggil ulang setiap kali data/periode berubah — chart lama di-destroy
 * supaya tidak ada "hantu" chart lama yang menumpuk.
 */
function renderBalanceChart() {
    if (!balanceChartRef.value) return;
    if (balanceChartInstance) {
        balanceChartInstance.destroy();
        balanceChartInstance = null;
    }

    const points = balanceHistoryData.value?.points || [];
    if (points.length === 0) return;

    const isDark = document.documentElement.classList.contains('dark');
    const walletColor = balanceHistoryWallet.value?.color || '#14b8a6';

    const ctx = balanceChartRef.value.getContext('2d');
    balanceChartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: points.map(p => formatChartDate(p.date, balanceHistoryData.value?.granularity)),
            datasets: [{
                label: 'Saldo',
                data: points.map(p => p.balance),
                borderColor: walletColor,
                backgroundColor: walletColor + '20',
                borderWidth: 2,
                fill: true,
                tension: 0.25,
                pointRadius: points.length > 60 ? 0 : 3,
                pointHoverRadius: 5,
                pointBackgroundColor: walletColor,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => {
                            const p = points[ctx.dataIndex];
                            const deltaStr = p.delta === 0
                                ? 'Tidak ada perubahan'
                                : (p.delta > 0 ? '+' : '') + formatCurrency(p.delta);
                            return [
                                `Saldo: ${formatCurrency(ctx.parsed.y)}`,
                                `Perubahan: ${deltaStr}`,
                            ];
                        },
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        maxTicksLimit: 8,
                        color: isDark ? '#94a3b8' : '#64748b',
                        font: { size: 10 },
                    },
                },
                y: {
                    grid: {
                        color: isDark ? 'rgba(148, 163, 184, 0.12)' : 'rgba(100, 116, 139, 0.1)',
                    },
                    ticks: {
                        color: isDark ? '#94a3b8' : '#64748b',
                        font: { size: 10 },
                        callback: (value) => compactCurrency(value),
                    },
                },
            },
        },
    });
}

/**
 * Format label sumbu-X sesuai granularity.
 * Daily: "12 Apr", Weekly: "12 Apr", Monthly: "Apr 2026".
 */
function formatChartDate(isoDate, granularity) {
    const d = new Date(isoDate);
    if (granularity === 'monthly') {
        return d.toLocaleDateString('id-ID', { month: 'short', year: 'numeric' });
    }
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
}

/**
 * Format angka kompak untuk label sumbu-Y (contoh: 1.5jt, 500rb).
 * Supaya label chart tidak kepanjangan.
 */
function compactCurrency(value) {
    const abs = Math.abs(value);
    if (abs >= 1_000_000_000) return (value / 1_000_000_000).toFixed(1).replace('.0', '') + 'M';
    if (abs >= 1_000_000) return (value / 1_000_000).toFixed(1).replace('.0', '') + 'jt';
    if (abs >= 1_000) return (value / 1_000).toFixed(0) + 'rb';
    return String(value);
}

/**
 * Saat dialog ditutup atau user logout, pastikan chart di-destroy
 * supaya tidak bocor memory.
 */
onBeforeUnmount(() => {
    if (balanceChartInstance) {
        balanceChartInstance.destroy();
        balanceChartInstance = null;
    }
});

/**
 * Buka dialog transfer.
 * Opsional: pre-fill wallet asal jika dibuka dari konteks wallet tertentu.
 */
function openTransferDialog(fromWallet = null) {
    transferForm.value = getDefaultTransferForm();
    transferFormErrors.value = {};
    if (fromWallet) {
        transferForm.value.from_wallet_id = fromWallet.id;
    }
    transferDialogVisible.value = true;
}

/**
 * Opsi wallet untuk Select di dialog transfer.
 * Hanya wallet aktif & bukan trash yang boleh jadi sumber/tujuan.
 */
const transferableWallets = computed(() =>
    wallets.value.filter(w => !w.deleted_at && w.is_active)
);

/**
 * Saldo wallet asal yang sedang dipilih di form transfer.
 * Dipakai untuk validasi client-side agar transfer tidak melebihi saldo.
 */
const fromWalletBalance = computed(() => {
    if (!transferForm.value.from_wallet_id) return null;
    const w = transferableWallets.value.find(x => x.id === transferForm.value.from_wallet_id);
    return w ? (w.balance ?? 0) : null;
});

/** true jika jumlah transfer melebihi saldo dompet asal */
const transferExceedsBalance = computed(() => {
    if (fromWalletBalance.value === null || !transferForm.value.amount) return false;
    return transferForm.value.amount > fromWalletBalance.value;
});

/**
 * Submit form transfer ke API.
 * Backend akan membuat 2 transaction (transfer_out + transfer_in) dengan
 * transfer_group_id yang sama secara atomik via DB transaction.
 */
async function submitTransfer() {
    transferFormErrors.value = {};

    // Validasi client-side ringan
    if (!transferForm.value.from_wallet_id) {
        transferFormErrors.value.from_wallet_id = 'Pilih dompet asal.';
        return;
    }
    if (!transferForm.value.to_wallet_id) {
        transferFormErrors.value.to_wallet_id = 'Pilih dompet tujuan.';
        return;
    }
    if (transferForm.value.from_wallet_id === transferForm.value.to_wallet_id) {
        transferFormErrors.value.to_wallet_id = 'Dompet asal & tujuan tidak boleh sama.';
        return;
    }
    if (!transferForm.value.amount || transferForm.value.amount <= 0) {
        transferFormErrors.value.amount = 'Jumlah transfer harus lebih dari 0.';
        return;
    }
    // Cek saldo client-side (backend juga memvalidasi sebagai pengaman ganda)
    if (transferExceedsBalance.value) {
        transferFormErrors.value.amount = `Saldo dompet asal hanya ${formatCurrency(fromWalletBalance.value ?? 0)}.`;
        return;
    }
    if (!transferForm.value.description.trim()) {
        transferFormErrors.value.description = 'Keterangan wajib diisi.';
        return;
    }

    transferSubmitting.value = true;
    try {
        const payload = {
            from_wallet_id: transferForm.value.from_wallet_id,
            to_wallet_id: transferForm.value.to_wallet_id,
            amount: transferForm.value.amount,
            description: transferForm.value.description.trim(),
            note: transferForm.value.note.trim() || null,
            transaction_date: transferForm.value.transaction_date,
        };

        await transferApi.store(payload);

        // Cari nama wallet untuk pesan toast biar lebih jelas
        const from = transferableWallets.value.find(w => w.id === payload.from_wallet_id);
        const to = transferableWallets.value.find(w => w.id === payload.to_wallet_id);

        toast.add({
            severity: 'success',
            summary: 'Transfer Berhasil',
            detail: `${formatCurrency(payload.amount)} dipindahkan dari "${from?.name}" ke "${to?.name}".`,
            life: 3500,
        });

        transferDialogVisible.value = false;
        fetchWallets(); // Refresh saldo & progress budget semua wallet
    } catch (error) {
        // Handle error validasi dari server (422)
        if (error.response?.status === 422) {
            const serverErrors = error.response.data.errors || {};
            for (const [field, messages] of Object.entries(serverErrors)) {
                transferFormErrors.value[field] = Array.isArray(messages) ? messages[0] : messages;
            }
        } else {
            toast.add({
                severity: 'error',
                summary: 'Gagal Transfer',
                detail: error.response?.data?.message || 'Terjadi kesalahan saat transfer.',
                life: 3500,
            });
        }
    } finally {
        transferSubmitting.value = false;
    }
}

// ==================== METHODS: UI HELPERS ====================

/**
 * Warna teks persentase budget berdasarkan tingkat penggunaan.
 * Hijau (aman) → Kuning (waspada) → Merah (bahaya)
 */
function budgetPercentageColor(percentage) {
    if (percentage >= 90) return 'text-red-500';
    if (percentage >= 70) return 'text-amber-500';
    return 'text-green-500';
}

/**
 * Warna progress bar berdasarkan persentase budget terpakai.
 * Gradient dari hijau ke merah seiring budget menipis.
 */
function budgetBarColor(percentage) {
    if (percentage >= 90) return 'bg-red-500';
    if (percentage >= 70) return 'bg-amber-500';
    return 'bg-green-500';
}

// ==================== WATCHERS ====================

/**
 * Watch perubahan filter — otomatis refetch data.
 * Menggunakan watch dari Vue untuk memantau perubahan filterType.
 */
import { watch } from 'vue';

watch(filterType, () => {
    fetchWallets();
});
</script>
