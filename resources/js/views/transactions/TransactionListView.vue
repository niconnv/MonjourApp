<!--
  ==========================================================================
  TransactionListView — Halaman Transaksi Keluarga
  ==========================================================================

  Halaman ini adalah jantung aplikasi — tempat mencatat & melihat semua
  pemasukan dan pengeluaran keluarga.

  FITUR:
  1. Summary cards: total income, expense, dan net bulan ini
  2. Filter lengkap: search, tipe, wallet, tanggal, tag
  3. List transaksi (grouped by tanggal) dengan pagination
  4. Create/Edit transaksi via dialog
  5. Upload lampiran (struk, foto bukti)
  6. Tag selector dengan auto-create
  7. Soft delete → trash → restore / hapus permanen

  AKSES:
  - Admin & member bisa CRUD (create, edit, delete)
  - Viewer hanya bisa lihat (tombol edit/hapus disembunyikan)

  LAYOUT:
  - Mobile: list vertikal, filter dibungkus accordion
  - Desktop: summary 3 kolom, filter horizontal, list dengan info lengkap
-->

<template>
  <div class="space-y-6">

    <!-- ============================================================== -->
    <!-- HEADER — Judul + Tombol Tambah                                 -->
    <!-- ============================================================== -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-surface-800 dark:text-surface-100">
          Transaksi
        </h1>
        <p class="text-sm text-surface-500 dark:text-surface-400 mt-1">
          Catat & lacak pemasukan dan pengeluaran keluarga
        </p>
      </div>

      <div class="flex items-center gap-2">
        <!-- Toggle trash view -->
        <Button
          :icon="showTrash ? 'pi pi-inbox' : 'pi pi-trash'"
          :label="showTrash ? 'Aktif' : 'Trash'"
          :severity="showTrash ? 'primary' : 'secondary'"
          :outlined="!showTrash"
          size="small"
          @click="toggleTrashView"
        />

        <!-- Tombol Tambah Transaksi (admin & member only) -->
        <Button
          v-if="canWrite && !showTrash"
          icon="pi pi-plus"
          label="Catat Transaksi"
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
        Gabung/buat keluarga dulu sebelum bisa mencatat transaksi.
      </p>
      <Button
        icon="pi pi-users"
        label="Ke Halaman Keluarga"
        @click="$router.push({ name: 'family' })"
      />
    </div>

    <template v-else>

      <!-- ============================================================ -->
      <!-- SUMMARY CARDS — Ringkasan bulan ini                          -->
      <!-- ============================================================ -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <!-- Card: Pemasukan -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 relative overflow-hidden">
          <div class="absolute top-0 right-0 w-24 h-24 -mr-8 -mt-8 rounded-full bg-emerald-500/5 dark:bg-emerald-500/10" />
          <div class="relative">
            <div class="flex items-center gap-2 text-emerald-600 dark:text-emerald-400 mb-2">
              <i class="pi pi-arrow-down-left text-sm" />
              <span class="text-xs font-semibold uppercase tracking-wider">Pemasukan</span>
            </div>
            <p class="text-2xl font-bold text-surface-800 dark:text-surface-100">
              {{ formatCurrency(summary.income) }}
            </p>
            <p class="text-xs text-surface-400 mt-1">Bulan ini</p>
          </div>
        </div>

        <!-- Card: Pengeluaran -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 relative overflow-hidden">
          <div class="absolute top-0 right-0 w-24 h-24 -mr-8 -mt-8 rounded-full bg-rose-500/5 dark:bg-rose-500/10" />
          <div class="relative">
            <div class="flex items-center gap-2 text-rose-600 dark:text-rose-400 mb-2">
              <i class="pi pi-arrow-up-right text-sm" />
              <span class="text-xs font-semibold uppercase tracking-wider">Pengeluaran</span>
            </div>
            <p class="text-2xl font-bold text-surface-800 dark:text-surface-100">
              {{ formatCurrency(summary.expense) }}
            </p>
            <p class="text-xs text-surface-400 mt-1">Bulan ini</p>
          </div>
        </div>

        <!-- Card: Net (pemasukan - pengeluaran) -->
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-5 relative overflow-hidden">
          <div
            class="absolute top-0 right-0 w-24 h-24 -mr-8 -mt-8 rounded-full"
            :class="netAmount >= 0 ? 'bg-teal-500/5 dark:bg-teal-500/10' : 'bg-amber-500/5 dark:bg-amber-500/10'"
          />
          <div class="relative">
            <div
              class="flex items-center gap-2 mb-2"
              :class="netAmount >= 0 ? 'text-teal-600 dark:text-teal-400' : 'text-amber-600 dark:text-amber-400'"
            >
              <i :class="netAmount >= 0 ? 'pi pi-wallet' : 'pi pi-exclamation-triangle'" class="text-sm" />
              <span class="text-xs font-semibold uppercase tracking-wider">Selisih</span>
            </div>
            <p
              class="text-2xl font-bold"
              :class="netAmount >= 0 ? 'text-surface-800 dark:text-surface-100' : 'text-amber-600 dark:text-amber-400'"
            >
              {{ formatCurrency(netAmount) }}
            </p>
            <p class="text-xs text-surface-400 mt-1">
              {{ netAmount >= 0 ? 'Surplus' : 'Defisit' }}
            </p>
          </div>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- FILTER BAR                                                   -->
      <!-- ============================================================ -->
      <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-4">
        <div class="flex flex-col lg:flex-row gap-3">
          <!-- Search -->
          <div class="flex-1">
            <IconField>
              <InputIcon class="pi pi-search" />
              <InputText
                v-model="filters.search"
                placeholder="Cari keterangan atau catatan..."
                class="w-full"
                @keyup.enter="applyFilters"
              />
            </IconField>
          </div>

          <!-- Filter tipe -->
          <Select
            v-model="filters.type"
            :options="typeOptions"
            optionLabel="label"
            optionValue="value"
            placeholder="Semua Tipe"
            class="w-full lg:w-40"
            showClear
            @change="applyFilters"
          />

          <!-- Filter wallet -->
          <Select
            v-model="filters.wallet_id"
            :options="walletOptions"
            optionLabel="name"
            optionValue="id"
            placeholder="Semua Dompet"
            class="w-full lg:w-48"
            showClear
            @change="applyFilters"
          />

          <!-- Filter sumber: recurring vs manual -->
          <Select
            v-model="filters.source"
            :options="sourceOptions"
            optionLabel="label"
            optionValue="value"
            placeholder="Semua Sumber"
            class="w-full lg:w-40"
            showClear
            @change="applyFilters"
          />

          <!-- Filter range tanggal -->
          <DatePicker
            v-model="dateRange"
            selectionMode="range"
            dateFormat="dd M yy"
            placeholder="Rentang tanggal"
            class="w-full lg:w-56"
            showIcon
            showButtonBar
            @update:modelValue="onDateRangeChange"
          />

          <!-- Reset filter -->
          <Button
            icon="pi pi-refresh"
            severity="secondary"
            text
            v-tooltip.top="'Reset filter'"
            @click="resetFilters"
          />
        </div>

        <!-- Tag filter chips (kalau ada tag dipilih) -->
        <div v-if="filters.tag_ids.length > 0" class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-surface-100 dark:border-surface-800">
          <span class="text-xs text-surface-500">Tag:</span>
          <Chip
            v-for="tagId in filters.tag_ids"
            :key="tagId"
            :label="getTagLabel(tagId)"
            removable
            class="!text-xs"
            @remove="removeTagFilter(tagId)"
          />
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- LOADING STATE                                                -->
      <!-- ============================================================ -->
      <div v-if="loading" class="space-y-2">
        <div
          v-for="i in 6"
          :key="i"
          class="bg-white dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-700 p-4 animate-pulse"
        >
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-surface-200 dark:bg-surface-700" />
            <div class="flex-1 space-y-2">
              <div class="h-4 bg-surface-200 dark:bg-surface-700 rounded w-1/3" />
              <div class="h-3 bg-surface-200 dark:bg-surface-700 rounded w-1/4" />
            </div>
            <div class="h-5 bg-surface-200 dark:bg-surface-700 rounded w-24" />
          </div>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- EMPTY STATE                                                  -->
      <!-- ============================================================ -->
      <div
        v-else-if="transactions.length === 0"
        class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-12 text-center"
      >
        <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center">
          <i :class="showTrash ? 'pi pi-trash' : 'pi pi-receipt'" class="text-2xl text-primary-500" />
        </div>
        <h3 class="text-lg font-semibold text-surface-700 dark:text-surface-200 mb-1">
          {{ showTrash ? 'Trash Kosong' : 'Belum Ada Transaksi' }}
        </h3>
        <p class="text-sm text-surface-500 dark:text-surface-400 mb-4">
          {{ showTrash
            ? 'Tidak ada transaksi yang dihapus.'
            : hasActiveFilter
              ? 'Tidak ada transaksi yang cocok dengan filter.'
              : 'Mulai catat transaksi pertama keluargamu.'
          }}
        </p>
        <Button
          v-if="!showTrash && !hasActiveFilter && canWrite"
          icon="pi pi-plus"
          label="Catat Transaksi"
          @click="openCreateDialog"
        />
        <Button
          v-else-if="hasActiveFilter"
          icon="pi pi-refresh"
          label="Reset Filter"
          severity="secondary"
          outlined
          @click="resetFilters"
        />
      </div>

      <!-- ============================================================ -->
      <!-- TRANSACTION LIST — Grouped by date                           -->
      <!-- ============================================================ -->
      <div v-else class="space-y-4">
        <div
          v-for="group in groupedTransactions"
          :key="group.date"
          class="space-y-2"
        >
          <!-- Date header -->
          <div class="flex items-center gap-3 px-1">
            <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-300">
              {{ formatDateLabel(group.date) }}
            </h3>
            <div class="flex-1 h-px bg-surface-200 dark:bg-surface-800" />
            <span
              class="text-xs font-medium"
              :class="group.net >= 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"
            >
              {{ group.net >= 0 ? '+' : '' }}{{ formatCurrency(group.net) }}
            </span>
          </div>

          <!-- Transaction rows -->
          <!-- Pakai bg-surface-900 (solid) di dark mode biar hover pakai surface-800 solid bisa kelihatan kontras -->
          <div class="bg-white dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-700 overflow-hidden divide-y divide-surface-100 dark:divide-surface-800">
            <div
              v-for="tx in group.items"
              :key="tx.id"
              class="relative flex items-center gap-3 p-4 transition-colors cursor-pointer group hover:bg-teal-50/60 dark:hover:bg-surface-800 before:absolute before:left-0 before:top-2 before:bottom-2 before:w-0.5 before:rounded-full before:bg-teal-500 before:opacity-0 hover:before:opacity-100 before:transition-opacity"
              @click="openDetailDialog(tx)"
            >
              <!-- Icon wallet dengan warna -->
              <div
                class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0"
                :style="{ backgroundColor: (tx.wallet?.color || '#14b8a6') + '20' }"
              >
                <i
                  :class="tx.wallet?.icon || 'pi pi-wallet'"
                  class="text-lg"
                  :style="{ color: tx.wallet?.color || '#14b8a6' }"
                />
              </div>

              <!-- Keterangan & metadata -->
              <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                  <p class="font-medium text-surface-800 dark:text-surface-100 truncate">
                    {{ tx.description }}
                  </p>
                  <!-- Badge tipe — transfer_in = hijau (masuk), transfer_out = merah (keluar) -->
                  <span
                    class="text-[10px] px-1.5 py-0.5 rounded font-semibold uppercase tracking-wider"
                    :class="isIncomingTx(tx)
                      ? 'bg-emerald-50 dark:bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                      : 'bg-rose-50 dark:bg-rose-500/10 text-rose-600 dark:text-rose-400'"
                  >
                    {{ typeLabelOf(tx) }}
                  </span>
                  <!-- Badge recurring -->
                  <span
                    v-if="tx.recurring_transaction_id"
                    class="text-[10px] px-1.5 py-0.5 rounded font-semibold bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400"
                    v-tooltip.top="tx.recurring_transaction?.description ? `Dari: ${tx.recurring_transaction.description} (${tx.recurring_transaction.frequency})` : 'Transaksi berulang'"
                  >
                    <i class="pi pi-sync text-[9px] mr-0.5" />Berulang
                  </span>
                  <!-- Icon attachment kalau ada -->
                  <i
                    v-if="tx.attachments?.length > 0"
                    class="pi pi-paperclip text-xs text-surface-400"
                    v-tooltip.top="`${tx.attachments.length} lampiran`"
                  />
                </div>
                <div class="flex items-center gap-2 mt-0.5 text-xs text-surface-500 dark:text-surface-400">
                  <span class="truncate">{{ tx.wallet?.name }}</span>
                  <span class="text-surface-300 dark:text-surface-600">•</span>
                  <span class="truncate">{{ tx.user?.name }}</span>
                  <!-- Tag inline -->
                  <template v-if="tx.tags?.length > 0">
                    <span class="text-surface-300 dark:text-surface-600">•</span>
                    <span class="flex items-center gap-1 truncate">
                      <span
                        v-for="tag in tx.tags.slice(0, 2)"
                        :key="tag.id"
                        class="px-1.5 py-0.5 rounded text-[10px] font-medium"
                        :style="{
                          backgroundColor: (tag.color || '#6b7280') + '20',
                          color: tag.color || '#6b7280',
                        }"
                      >
                        {{ tag.name }}
                      </span>
                      <span v-if="tx.tags.length > 2" class="text-[10px]">
                        +{{ tx.tags.length - 2 }}
                      </span>
                    </span>
                  </template>
                </div>
              </div>

              <!-- Amount — transfer_in hijau & +, transfer_out merah & - -->
              <div class="text-right shrink-0">
                <p
                  class="font-bold"
                  :class="isIncomingTx(tx)
                    ? 'text-emerald-600 dark:text-emerald-400'
                    : 'text-rose-600 dark:text-rose-400'"
                >
                  {{ isIncomingTx(tx) ? '+' : '-' }}{{ formatCurrency(tx.amount) }}
                </p>
              </div>

              <!-- Tombol aksi (muncul saat hover, di desktop) -->
              <div
                v-if="showTrash"
                class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity"
                @click.stop
              >
                <Button
                  v-if="canWrite"
                  icon="pi pi-refresh"
                  text
                  rounded
                  size="small"
                  severity="success"
                  v-tooltip.top="'Restore'"
                  @click="handleRestore(tx)"
                />
                <Button
                  v-if="authStore.isAdmin"
                  icon="pi pi-times"
                  text
                  rounded
                  size="small"
                  severity="danger"
                  v-tooltip.top="'Hapus permanen'"
                  @click="handleForceDelete(tx)"
                />
              </div>
            </div>
          </div>
        </div>

        <!-- ========================================================== -->
        <!-- PAGINATION                                                 -->
        <!-- ========================================================== -->
        <div
          v-if="pagination.last_page > 1"
          class="flex items-center justify-between bg-white dark:bg-surface-900 rounded-xl border border-surface-200 dark:border-surface-700 px-4 py-3"
        >
          <p class="text-sm text-surface-500 dark:text-surface-400">
            Menampilkan <b>{{ pagination.from }}</b>–<b>{{ pagination.to }}</b>
            dari <b>{{ pagination.total }}</b> transaksi
          </p>
          <div class="flex items-center gap-1">
            <Button
              icon="pi pi-angle-left"
              text
              rounded
              size="small"
              :disabled="pagination.current_page === 1"
              @click="changePage(pagination.current_page - 1)"
            />
            <span class="px-3 text-sm font-medium text-surface-700 dark:text-surface-300">
              {{ pagination.current_page }} / {{ pagination.last_page }}
            </span>
            <Button
              icon="pi pi-angle-right"
              text
              rounded
              size="small"
              :disabled="pagination.current_page === pagination.last_page"
              @click="changePage(pagination.current_page + 1)"
            />
          </div>
        </div>
      </div>
    </template>

    <!-- ============================================================== -->
    <!-- DIALOG: Create / Edit Transaction                              -->
    <!-- ============================================================== -->
    <Dialog
      v-model:visible="formDialogVisible"
      :header="isEditing ? 'Edit Transaksi' : 'Catat Transaksi Baru'"
      modal
      :style="{ width: '560px' }"
      :breakpoints="{ '768px': '95vw' }"
      :closable="!submitting"
      :closeOnEscape="!submitting"
    >
      <div class="space-y-4">
        <!-- Tipe transaksi (toggle) -->
        <div class="flex gap-2 p-1 rounded-xl bg-surface-100 dark:bg-surface-800">
          <button
            type="button"
            class="flex-1 py-2.5 rounded-lg text-sm font-semibold transition-all"
            :class="form.type === 'expense'
              ? 'bg-white dark:bg-surface-700 text-rose-600 dark:text-rose-400 shadow-sm'
              : 'text-surface-500 hover:text-surface-700 dark:hover:text-surface-300'"
            @click="form.type = 'expense'"
          >
            <i class="pi pi-arrow-up-right mr-1" /> Pengeluaran
          </button>
          <button
            type="button"
            class="flex-1 py-2.5 rounded-lg text-sm font-semibold transition-all"
            :class="form.type === 'income'
              ? 'bg-white dark:bg-surface-700 text-emerald-600 dark:text-emerald-400 shadow-sm'
              : 'text-surface-500 hover:text-surface-700 dark:hover:text-surface-300'"
            @click="form.type = 'income'"
          >
            <i class="pi pi-arrow-down-left mr-1" /> Pemasukan
          </button>
        </div>

        <!-- Amount — input besar, ditonjolkan -->
        <div>
          <label class="text-xs font-semibold text-surface-500 uppercase tracking-wider">
            Jumlah <span class="text-red-400">*</span>
          </label>
          <InputNumber
            v-model="form.amount"
            mode="currency"
            currency="IDR"
            locale="id-ID"
            :minFractionDigits="0"
            placeholder="Rp 0"
            class="w-full mt-1"
            inputClass="!text-2xl !font-bold"
            :invalid="!!formErrors.amount"
          />
          <small v-if="formErrors.amount" class="text-red-400">{{ formErrors.amount }}</small>
        </div>

        <!-- Wallet -->
        <div>
          <label class="text-xs font-semibold text-surface-500 uppercase tracking-wider">
            Dompet <span class="text-red-400">*</span>
          </label>
          <Select
            v-model="form.wallet_id"
            :options="walletOptions"
            optionLabel="name"
            optionValue="id"
            placeholder="Pilih dompet"
            class="w-full mt-1"
            :invalid="!!formErrors.wallet_id"
          >
            <template #value="slotProps">
              <div v-if="slotProps.value" class="flex items-center gap-2">
                <i
                  :class="getWallet(slotProps.value)?.icon || 'pi pi-wallet'"
                  :style="{ color: getWallet(slotProps.value)?.color || '#14b8a6' }"
                />
                <span>{{ getWallet(slotProps.value)?.name }}</span>
              </div>
              <span v-else>{{ slotProps.placeholder }}</span>
            </template>
            <template #option="slotProps">
              <div class="flex items-center gap-2">
                <i
                  :class="slotProps.option.icon || 'pi pi-wallet'"
                  :style="{ color: slotProps.option.color || '#14b8a6' }"
                />
                <span>{{ slotProps.option.name }}</span>
              </div>
            </template>
          </Select>
          <small v-if="formErrors.wallet_id" class="text-red-400">{{ formErrors.wallet_id }}</small>
        </div>

        <!-- Description -->
        <div>
          <label class="text-xs font-semibold text-surface-500 uppercase tracking-wider">
            Keterangan <span class="text-red-400">*</span>
          </label>
          <InputText
            v-model="form.description"
            placeholder="Contoh: Belanja pasar"
            class="w-full mt-1"
            :invalid="!!formErrors.description"
          />
          <small v-if="formErrors.description" class="text-red-400">{{ formErrors.description }}</small>
        </div>

        <!-- Date -->
        <div>
          <label class="text-xs font-semibold text-surface-500 uppercase tracking-wider">
            Tanggal
          </label>
          <DatePicker
            v-model="form.transaction_date"
            dateFormat="dd MM yy"
            :maxDate="new Date()"
            class="w-full mt-1"
            showIcon
          />
        </div>

        <!-- Tag selector -->
        <div>
          <label class="text-xs font-semibold text-surface-500 uppercase tracking-wider">
            Tag (opsional)
          </label>
          <MultiSelect
            v-model="form.tag_ids"
            :options="tagOptions"
            optionLabel="name"
            optionValue="id"
            :filter="true"
            placeholder="Pilih tag..."
            class="w-full mt-1"
            :maxSelectedLabels="3"
          >
            <template #option="slotProps">
              <div class="flex items-center gap-2">
                <span
                  class="w-2.5 h-2.5 rounded-full"
                  :style="{ backgroundColor: slotProps.option.color || '#6b7280' }"
                />
                <span>{{ slotProps.option.name }}</span>
              </div>
            </template>
            <template #footer>
              <div class="p-2 border-t border-surface-200 dark:border-surface-700">
                <div class="flex gap-2">
                  <InputText
                    v-model="newTagName"
                    placeholder="Buat tag baru..."
                    size="small"
                    class="flex-1"
                    @keyup.enter="handleCreateTag"
                  />
                  <Button
                    icon="pi pi-plus"
                    size="small"
                    :loading="creatingTag"
                    :disabled="!newTagName.trim()"
                    @click="handleCreateTag"
                  />
                </div>
              </div>
            </template>
          </MultiSelect>
        </div>

        <!-- Note (optional) -->
        <div>
          <label class="text-xs font-semibold text-surface-500 uppercase tracking-wider">
            Catatan (opsional)
          </label>
          <Textarea
            v-model="form.note"
            rows="2"
            placeholder="Catatan tambahan..."
            class="w-full mt-1"
            autoResize
          />
        </div>
      </div>

      <template #footer>
        <Button
          label="Batal"
          severity="secondary"
          text
          :disabled="submitting"
          @click="formDialogVisible = false"
        />
        <Button
          :label="isEditing ? 'Simpan' : 'Catat'"
          icon="pi pi-check"
          :loading="submitting"
          @click="handleSubmit"
        />
      </template>
    </Dialog>

    <!-- ============================================================== -->
    <!-- DIALOG: Detail Transaction                                     -->
    <!-- ============================================================== -->
    <Dialog
      v-model:visible="detailDialogVisible"
      header="Detail Transaksi"
      modal
      :style="{ width: '560px' }"
      :breakpoints="{ '768px': '95vw' }"
    >
      <div v-if="selectedTransaction" class="space-y-4">
        <!-- Amount hero -->
        <div class="text-center py-4">
          <p
            class="text-3xl font-bold"
            :class="isIncomingTx(selectedTransaction)
              ? 'text-emerald-600 dark:text-emerald-400'
              : 'text-rose-600 dark:text-rose-400'"
          >
            {{ isIncomingTx(selectedTransaction) ? '+' : '-' }}{{ formatCurrency(selectedTransaction.amount) }}
          </p>
          <p class="text-sm text-surface-500 mt-1">
            {{ typeLongLabelOf(selectedTransaction) }}
          </p>
        </div>

        <!-- Info rows -->
        <div class="space-y-3 text-sm">
          <div class="flex items-start gap-3">
            <i class="pi pi-tag text-surface-400 mt-0.5 w-4" />
            <div class="flex-1">
              <p class="text-surface-500 text-xs">Keterangan</p>
              <p class="text-surface-800 dark:text-surface-100 font-medium">{{ selectedTransaction.description }}</p>
            </div>
          </div>

          <div class="flex items-start gap-3">
            <i class="pi pi-wallet text-surface-400 mt-0.5 w-4" />
            <div class="flex-1">
              <p class="text-surface-500 text-xs">Dompet</p>
              <div class="flex items-center gap-2">
                <i
                  :class="selectedTransaction.wallet?.icon || 'pi pi-wallet'"
                  :style="{ color: selectedTransaction.wallet?.color || '#14b8a6' }"
                />
                <span class="text-surface-800 dark:text-surface-100 font-medium">
                  {{ selectedTransaction.wallet?.name }}
                </span>
              </div>
            </div>
          </div>

          <div class="flex items-start gap-3">
            <i class="pi pi-calendar text-surface-400 mt-0.5 w-4" />
            <div class="flex-1">
              <p class="text-surface-500 text-xs">Tanggal</p>
              <p class="text-surface-800 dark:text-surface-100 font-medium">
                {{ formatFullDate(selectedTransaction.transaction_date) }}
              </p>
            </div>
          </div>

          <div class="flex items-start gap-3">
            <i class="pi pi-user text-surface-400 mt-0.5 w-4" />
            <div class="flex-1">
              <p class="text-surface-500 text-xs">Dicatat oleh</p>
              <p class="text-surface-800 dark:text-surface-100 font-medium">
                {{ selectedTransaction.user?.name }}
              </p>
            </div>
          </div>

          <div v-if="selectedTransaction.tags?.length > 0" class="flex items-start gap-3">
            <i class="pi pi-hashtag text-surface-400 mt-0.5 w-4" />
            <div class="flex-1">
              <p class="text-surface-500 text-xs mb-1">Tag</p>
              <div class="flex flex-wrap gap-1">
                <span
                  v-for="tag in selectedTransaction.tags"
                  :key="tag.id"
                  class="px-2 py-0.5 rounded text-xs font-medium"
                  :style="{
                    backgroundColor: (tag.color || '#6b7280') + '20',
                    color: tag.color || '#6b7280',
                  }"
                >
                  {{ tag.name }}
                </span>
              </div>
            </div>
          </div>

          <div v-if="selectedTransaction.note" class="flex items-start gap-3">
            <i class="pi pi-align-left text-surface-400 mt-0.5 w-4" />
            <div class="flex-1">
              <p class="text-surface-500 text-xs">Catatan</p>
              <p class="text-surface-700 dark:text-surface-200 whitespace-pre-wrap">
                {{ selectedTransaction.note }}
              </p>
            </div>
          </div>
        </div>

        <!-- Attachments section -->
        <div class="pt-4 border-t border-surface-200 dark:border-surface-700">
          <div class="flex items-center justify-between mb-3">
            <h4 class="text-sm font-semibold text-surface-700 dark:text-surface-300">
              <i class="pi pi-paperclip text-xs mr-1" />
              Lampiran
              <span v-if="selectedTransaction.attachments?.length" class="text-surface-400 font-normal">
                ({{ selectedTransaction.attachments.length }})
              </span>
            </h4>
            <Button
              v-if="canWrite && !showTrash"
              icon="pi pi-upload"
              label="Upload"
              size="small"
              text
              @click="triggerFileInput"
            />
            <input
              ref="fileInputRef"
              type="file"
              multiple
              accept=".jpg,.jpeg,.png,.webp,.pdf"
              class="hidden"
              @change="handleUploadAttachments"
            />
          </div>

          <!-- Attachment list -->
          <div v-if="selectedTransaction.attachments?.length > 0" class="space-y-2">
            <div
              v-for="att in selectedTransaction.attachments"
              :key="att.id"
              class="flex items-center gap-3 p-2.5 rounded-lg bg-surface-50 dark:bg-surface-800 border border-surface-200 dark:border-surface-700"
            >
              <div class="w-9 h-9 rounded-lg bg-primary-50 dark:bg-primary-500/10 flex items-center justify-center shrink-0">
                <i :class="getFileIcon(att.file_type)" class="text-primary-500" />
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-surface-800 dark:text-surface-100 truncate">
                  {{ att.file_name }}
                </p>
                <p class="text-xs text-surface-500">{{ formatFileSize(att.file_size) }}</p>
              </div>
              <Button
                icon="pi pi-download"
                text
                rounded
                size="small"
                v-tooltip.top="'Download'"
                @click="handleDownloadAttachment(att)"
              />
              <Button
                v-if="canWrite && !showTrash"
                icon="pi pi-trash"
                text
                rounded
                size="small"
                severity="danger"
                v-tooltip.top="'Hapus'"
                @click="handleDeleteAttachment(att)"
              />
            </div>
          </div>
          <p v-else class="text-sm text-surface-400 text-center py-4">
            Belum ada lampiran.
          </p>
        </div>
      </div>

      <template #footer>
        <div class="flex items-center gap-2 w-full">
          <!-- Tombol delete di kiri (destructive action) -->
          <!-- Untuk transfer, pakai handleDeleteTransfer supaya KEDUA sisi
               (transfer_out + transfer_in) dihapus bersama via API transfer. -->
          <Button
            v-if="canWrite && !showTrash"
            icon="pi pi-trash"
            label="Hapus"
            severity="danger"
            text
            @click="isTransferTx(selectedTransaction) ? handleDeleteTransfer(selectedTransaction) : handleDelete(selectedTransaction)"
          />
          <div class="flex-1" />
          <!-- Tombol edit & close di kanan -->
          <Button
            label="Tutup"
            severity="secondary"
            text
            @click="detailDialogVisible = false"
          />
          <!-- Transfer punya dialog edit sendiri (field terbatas). -->
          <Button
            v-if="canWrite && !showTrash"
            icon="pi pi-pencil"
            :label="isTransferTx(selectedTransaction) ? 'Edit Transfer' : 'Edit'"
            @click="isTransferTx(selectedTransaction) ? openEditTransferDialog(selectedTransaction) : openEditDialog(selectedTransaction)"
          />
        </div>
      </template>
    </Dialog>

    <!--
      ==================== DIALOG: EDIT TRANSFER ====================
      Dialog khusus edit transfer. Hanya amount, description, note, dan
      tanggal yang bisa diubah. Dompet asal/tujuan dikunci (read-only)
      sesuai desain UpdateTransferRequest backend.
    -->
    <Dialog
      v-model:visible="transferEditDialogVisible"
      :style="{ width: '480px' }"
      :modal="true"
      :dismissable-mask="true"
      :closable="!transferEditSubmitting"
      class="mx-3"
    >
      <template #header>
        <div class="flex items-center gap-2">
          <i class="pi pi-arrow-right-arrow-left text-indigo-500" />
          <span class="font-semibold text-surface-800 dark:text-surface-100">Edit Transfer</span>
        </div>
      </template>

      <div class="space-y-4">
        <!-- Info wallet asal → tujuan (read-only) -->
        <div class="rounded-lg bg-surface-100 dark:bg-surface-800 p-3 text-sm">
          <div class="flex items-center justify-between">
            <span class="text-surface-500 dark:text-surface-400">Dari</span>
            <span class="font-medium text-surface-800 dark:text-surface-100">
              {{ editingTransferContext.fromWalletName || '-' }}
            </span>
          </div>
          <div class="flex items-center justify-between mt-1">
            <span class="text-surface-500 dark:text-surface-400">Ke</span>
            <span class="font-medium text-surface-800 dark:text-surface-100">
              {{ editingTransferContext.toWalletName || '-' }}
            </span>
          </div>
          <p class="mt-2 text-xs text-surface-500 dark:text-surface-400">
            Dompet tidak bisa diganti. Untuk ganti dompet, hapus transfer ini lalu buat transfer baru.
          </p>
        </div>

        <!-- Field: Jumlah -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-200 mb-1">
            Jumlah <span class="text-red-500">*</span>
          </label>
          <InputNumber
            v-model="transferEditForm.amount"
            mode="currency"
            currency="IDR"
            locale="id-ID"
            :min="0"
            placeholder="0"
            class="w-full"
            :invalid="!!transferEditErrors.amount"
          />
          <small v-if="transferEditErrors.amount" class="text-red-400">
            {{ transferEditErrors.amount }}
          </small>
        </div>

        <!-- Field: Keterangan -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-200 mb-1">
            Keterangan <span class="text-red-500">*</span>
          </label>
          <InputText
            v-model="transferEditForm.description"
            placeholder="Contoh: Alokasi budget makan"
            class="w-full"
            :invalid="!!transferEditErrors.description"
          />
          <small v-if="transferEditErrors.description" class="text-red-400">
            {{ transferEditErrors.description }}
          </small>
        </div>

        <!-- Field: Tanggal -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-200 mb-1">
            Tanggal
          </label>
          <DatePicker
            v-model="transferEditForm.transaction_date"
            dateFormat="dd/mm/yy"
            :maxDate="new Date()"
            showIcon
            class="w-full"
          />
        </div>

        <!-- Field: Catatan -->
        <div>
          <label class="block text-sm font-medium text-surface-700 dark:text-surface-200 mb-1">
            Catatan
          </label>
          <Textarea
            v-model="transferEditForm.note"
            rows="3"
            placeholder="Catatan tambahan (opsional)"
            class="w-full"
          />
        </div>
      </div>

      <template #footer>
        <div class="flex items-center justify-end gap-2">
          <Button
            label="Batal"
            severity="secondary"
            text
            :disabled="transferEditSubmitting"
            @click="transferEditDialogVisible = false"
          />
          <Button
            label="Simpan"
            icon="pi pi-check"
            :loading="transferEditSubmitting"
            @click="submitTransferEdit"
          />
        </div>
      </template>
    </Dialog>

    <!-- Toast & ConfirmDialog sudah di-render global di App.vue — jangan duplikasi
         karena akan ada 2 instance yang listen ke service yang sama dan salah
         satunya tidak bisa di-close saat accept/reject. -->
  </div>
</template>

<script setup>
import { ref, computed, onMounted, reactive } from 'vue';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';

// PrimeVue components (import manual per view sesuai konvensi project)
import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import InputNumber from 'primevue/inputnumber';
import Textarea from 'primevue/textarea';
import Select from 'primevue/select';
import MultiSelect from 'primevue/multiselect';
import DatePicker from 'primevue/datepicker';
import Dialog from 'primevue/dialog';
import Chip from 'primevue/chip';
import IconField from 'primevue/iconfield';
import InputIcon from 'primevue/inputicon';

// Stores & composables
import { useAuthStore } from '@/stores/auth';
import { useFormatCurrency } from '@/composables/useFormatCurrency';

// API services
import { transactionApi } from '@/api/transaction';
import { transferApi } from '@/api/transfer';
import { tagApi } from '@/api/tag';
import { walletApi } from '@/api/wallet';

const authStore = useAuthStore();
const toast = useToast();
const confirm = useConfirm();
const { formatCurrency } = useFormatCurrency();

// ==================== HELPER: TIPE TRANSAKSI ====================
// Ada 4 tipe transaksi: income, expense, transfer_in, transfer_out.
// UI perlu memperlakukan income & transfer_in sebagai "uang masuk" (warna
// hijau, tanda +) dan expense & transfer_out sebagai "uang keluar" (warna
// merah, tanda -). Helper di bawah ini dipakai di banyak tempat (list,
// detail dialog, grouping net) — pusatkan di sini biar konsisten.

/** Apakah transaksi ini menambah saldo wallet tujuan? */
function isIncomingTx(tx) {
    return tx?.type === 'income' || tx?.type === 'transfer_in';
}

/**
 * Apakah transaksi ini bagian dari pasangan transfer?
 * Dipakai untuk memutuskan apakah tombol "Edit" buka dialog transaksi
 * biasa atau dialog khusus edit transfer.
 */
function isTransferTx(tx) {
    return !!tx?.transfer_group_id;
}

/** Label tipe transaksi untuk badge & detail dialog. */
function typeLabelOf(tx) {
    switch (tx?.type) {
        case 'income': return 'Masuk';
        case 'transfer_in': return 'Transfer Masuk';
        case 'expense': return 'Keluar';
        case 'transfer_out': return 'Transfer Keluar';
        default: return '';
    }
}

/** Label panjang untuk dialog detail. */
function typeLongLabelOf(tx) {
    switch (tx?.type) {
        case 'income': return 'Pemasukan';
        case 'transfer_in': return 'Transfer Masuk';
        case 'expense': return 'Pengeluaran';
        case 'transfer_out': return 'Transfer Keluar';
        default: return '';
    }
}

// ==================== STATE ====================

/** Daftar transaksi (data dari API) */
const transactions = ref([]);

/** Meta pagination */
const pagination = reactive({
    current_page: 1,
    per_page: 20,
    total: 0,
    last_page: 1,
    from: 0,
    to: 0,
});

/** Summary total pemasukan/pengeluaran bulan ini */
const summary = reactive({
    income: 0,
    expense: 0,
});

/** Loading state */
const loading = ref(false);

/** Flag user belum punya keluarga (403 dari middleware has-family) */
const noFamily = ref(false);

/** Flag menampilkan trash */
const showTrash = ref(false);

/** Daftar wallet (untuk dropdown) */
const walletOptions = ref([]);

/** Daftar tag (untuk multi-select) */
const tagOptions = ref([]);

/** Filter bar state */
const filters = reactive({
    search: '',
    type: null,
    wallet_id: null,
    source: null,
    date_from: null,
    date_to: null,
    tag_ids: [],
});

/** Model DatePicker range (Array of [from, to] Dates) */
const dateRange = ref(null);

/** Dialog states */
const formDialogVisible = ref(false);
const detailDialogVisible = ref(false);
const isEditing = ref(false);
const editingId = ref(null);
const submitting = ref(false);
const formErrors = ref({});
const selectedTransaction = ref(null);

/** Form create/edit */
const form = reactive(getDefaultForm());

/** Tag baru yang sedang dibuat inline */
const newTagName = ref('');
const creatingTag = ref(false);

/** File input ref untuk upload attachment */
const fileInputRef = ref(null);

/**
 * ==================== STATE: EDIT TRANSFER ====================
 *
 * Edit transfer PUNYA DIALOG TERPISAH dari edit transaksi biasa karena:
 * - Field yang bisa diubah lebih sedikit (tidak boleh ganti wallet asal/tujuan).
 * - Operasi atomik — update kedua sisi (transfer_out + transfer_in) via 1 endpoint
 *   PATCH /transfers/{groupId}.
 * - Backend cek saldo jika amount naik (race-safe dengan lockForUpdate).
 */
const transferEditDialogVisible = ref(false);
const transferEditSubmitting = ref(false);
const transferEditErrors = ref({});
const editingTransferGroupId = ref(null);
/** Informasi display dompet asal/tujuan (read-only di dialog edit) */
const editingTransferContext = ref({ fromWalletName: '', toWalletName: '' });
const transferEditForm = ref({
    amount: null,
    description: '',
    note: '',
    transaction_date: new Date(),
});

// ==================== OPTIONS ====================

const typeOptions = [
    { label: 'Pemasukan', value: 'income' },
    { label: 'Pengeluaran', value: 'expense' },
    // 'transfer' di-handle backend sebagai whereIn(['transfer_in', 'transfer_out'])
    // supaya kedua sisi pasangan transfer tampil saat filter ini dipilih.
    { label: 'Transfer', value: 'transfer' },
];

/** Opsi filter sumber transaksi */
const sourceOptions = [
    { label: 'Berulang', value: 'recurring' },
    { label: 'Manual', value: 'manual' },
];

// ==================== COMPUTED ====================

/**
 * User boleh create/edit/delete jika role admin atau member.
 * Viewer hanya bisa lihat.
 */
const canWrite = computed(() => ['admin', 'member'].includes(authStore.familyRole));

/** Selisih pemasukan - pengeluaran */
const netAmount = computed(() => summary.income - summary.expense);

/** Apakah ada filter aktif? */
const hasActiveFilter = computed(() =>
    !!filters.search ||
    !!filters.type ||
    !!filters.wallet_id ||
    !!filters.source ||
    !!filters.date_from ||
    filters.tag_ids.length > 0
);

/**
 * Group transaksi berdasarkan tanggal (YYYY-MM-DD).
 * Hasil: [{ date, items, net }, ...]
 * Agar tampilan seperti bank statement — transaksi per hari di-group.
 */
const groupedTransactions = computed(() => {
    const groups = {};

    for (const tx of transactions.value) {
        const date = tx.transaction_date;
        if (!groups[date]) {
            groups[date] = { date, items: [], net: 0 };
        }
        groups[date].items.push(tx);
        // Hitung net per tanggal: income & transfer_in = +, expense & transfer_out = -
        // Untuk transfer yang kedua sisinya di hari yang sama, net pair akan 0.
        const amount = parseFloat(tx.amount);
        groups[date].net += isIncomingTx(tx) ? amount : -amount;
    }

    // Sort by date descending (paling baru di atas)
    return Object.values(groups).sort((a, b) => b.date.localeCompare(a.date));
});

// ==================== LIFECYCLE ====================

onMounted(async () => {
    // Fetch wallets dulu (dipakai di dropdown & nama wallet di list)
    await Promise.all([fetchWallets(), fetchTags()]);
    await Promise.all([fetchTransactions(), fetchSummary()]);
});

// ==================== METHODS: FETCH DATA ====================

/**
 * Ambil daftar wallet keluarga untuk dropdown.
 * Data disimpan di walletOptions.
 */
async function fetchWallets() {
    try {
        const { data } = await walletApi.index({ is_active: 1 });
        walletOptions.value = data.data || [];
    } catch (error) {
        if (error.response?.status === 403) {
            noFamily.value = true;
        }
    }
}

/**
 * Ambil daftar tag keluarga untuk multi-select.
 */
async function fetchTags() {
    try {
        const { data } = await tagApi.index();
        tagOptions.value = data.data || [];
    } catch {
        // Diamkan saja — tag opsional, tidak critical
    }
}

/**
 * Ambil summary pemasukan/pengeluaran bulan ini.
 * Dilakukan terpisah dari index transaksi biar tidak terpengaruh filter.
 */
async function fetchSummary() {
    try {
        const now = new Date();
        const firstDay = new Date(now.getFullYear(), now.getMonth(), 1);
        const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0);

        const { data } = await transactionApi.index({
            date_from: formatDateISO(firstDay),
            date_to: formatDateISO(lastDay),
            per_page: 100, // ambil banyak untuk hitung total
        });

        // Jumlahkan per tipe. TRANSFER (transfer_in/out) sengaja TIDAK dihitung
        // karena transfer bukan uang masuk/keluar keluarga — cuma pindah kantong.
        // Memasukkan transfer_in ke income akan double-count (income asli + transfer).
        let income = 0;
        let expense = 0;
        for (const tx of data.data) {
            const amt = parseFloat(tx.amount);
            if (tx.type === 'income') income += amt;
            else if (tx.type === 'expense') expense += amt;
            // transfer_in & transfer_out diabaikan
        }
        summary.income = income;
        summary.expense = expense;
    } catch {
        // Diamkan, summary tidak critical
    }
}

/**
 * Ambil daftar transaksi dengan filter & pagination.
 */
async function fetchTransactions() {
    loading.value = true;
    try {
        const params = {
            page: pagination.current_page,
            per_page: pagination.per_page,
            sort: 'transaction_date',
            order: 'desc',
        };

        // Terapkan filter
        if (filters.search) params.search = filters.search;
        if (filters.type) params.type = filters.type;
        if (filters.wallet_id) params.wallet_id = filters.wallet_id;
        if (filters.source) params.source = filters.source;
        if (filters.date_from) params.date_from = filters.date_from;
        if (filters.date_to) params.date_to = filters.date_to;
        if (filters.tag_ids.length > 0) params.tag_ids = filters.tag_ids;
        if (showTrash.value) params.trashed = 'only';

        const { data } = await transactionApi.index(params);
        transactions.value = data.data || [];

        // Update pagination meta
        if (data.meta) {
            pagination.current_page = data.meta.current_page;
            pagination.per_page = data.meta.per_page;
            pagination.total = data.meta.total;
            pagination.last_page = data.meta.last_page;
            pagination.from = data.meta.from || 0;
            pagination.to = data.meta.to || 0;
        }

        noFamily.value = false;
    } catch (error) {
        if (error.response?.status === 403) {
            noFamily.value = true;
            return;
        }
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: 'Tidak dapat memuat transaksi.',
            life: 3000,
        });
    } finally {
        loading.value = false;
    }
}

// ==================== METHODS: FILTER ====================

function applyFilters() {
    pagination.current_page = 1;
    fetchTransactions();
}

function resetFilters() {
    filters.search = '';
    filters.type = null;
    filters.wallet_id = null;
    filters.source = null;
    filters.date_from = null;
    filters.date_to = null;
    filters.tag_ids = [];
    dateRange.value = null;
    applyFilters();
}

/**
 * Dipanggil saat DatePicker range berubah.
 * DatePicker mode range return Array [from, to] Date object (atau null).
 */
function onDateRangeChange(value) {
    if (Array.isArray(value) && value[0] && value[1]) {
        filters.date_from = formatDateISO(value[0]);
        filters.date_to = formatDateISO(value[1]);
        applyFilters();
    } else if (value === null) {
        filters.date_from = null;
        filters.date_to = null;
        applyFilters();
    }
}

function removeTagFilter(tagId) {
    filters.tag_ids = filters.tag_ids.filter((id) => id !== tagId);
    applyFilters();
}

function getTagLabel(tagId) {
    return tagOptions.value.find((t) => t.id === tagId)?.name || '';
}

function changePage(page) {
    if (page < 1 || page > pagination.last_page) return;
    pagination.current_page = page;
    fetchTransactions();
}

function toggleTrashView() {
    showTrash.value = !showTrash.value;
    pagination.current_page = 1;
    fetchTransactions();
}

// ==================== METHODS: CREATE / EDIT ====================

function getDefaultForm() {
    return {
        wallet_id: null,
        type: 'expense',
        amount: null,
        description: '',
        note: '',
        transaction_date: new Date(),
        tag_ids: [],
    };
}

function openCreateDialog() {
    Object.assign(form, getDefaultForm());
    // Set wallet default ke wallet pertama kalau ada
    if (walletOptions.value.length > 0) {
        form.wallet_id = walletOptions.value[0].id;
    }
    isEditing.value = false;
    editingId.value = null;
    formErrors.value = {};
    formDialogVisible.value = true;
}

function openEditDialog(tx) {
    Object.assign(form, {
        wallet_id: tx.wallet_id,
        type: tx.type,
        amount: parseFloat(tx.amount),
        description: tx.description,
        note: tx.note || '',
        transaction_date: new Date(tx.transaction_date),
        tag_ids: tx.tags?.map((t) => t.id) || [],
    });
    isEditing.value = true;
    editingId.value = tx.id;
    formErrors.value = {};
    detailDialogVisible.value = false;
    formDialogVisible.value = true;
}

/**
 * Submit form — create atau update.
 * Konversi Date object ke string ISO YYYY-MM-DD sebelum kirim ke API.
 */
async function handleSubmit() {
    submitting.value = true;
    formErrors.value = {};

    try {
        const payload = {
            wallet_id: form.wallet_id,
            type: form.type,
            amount: form.amount,
            description: form.description,
            note: form.note || null,
            transaction_date: form.transaction_date instanceof Date
                ? formatDateISO(form.transaction_date)
                : form.transaction_date,
            tag_ids: form.tag_ids,
        };

        if (isEditing.value) {
            await transactionApi.update(editingId.value, payload);
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Transaksi diperbarui.', life: 2000 });
        } else {
            await transactionApi.store(payload);
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Transaksi dicatat.', life: 2000 });
        }

        formDialogVisible.value = false;
        // Refresh data & summary
        await Promise.all([fetchTransactions(), fetchSummary()]);
    } catch (error) {
        // Laravel validation errors (422) → map ke formErrors
        if (error.response?.status === 422) {
            const errors = error.response.data.errors || {};
            for (const key in errors) {
                formErrors.value[key] = errors[key][0];
            }
            toast.add({
                severity: 'warn',
                summary: 'Validasi gagal',
                detail: 'Periksa kembali form.',
                life: 3000,
            });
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

// ==================== METHODS: DELETE / RESTORE ====================

function handleDelete(tx) {
    confirm.require({
        message: `Hapus transaksi "${tx.description}"? Transaksi akan dipindahkan ke trash.`,
        header: 'Konfirmasi Hapus',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Hapus',
        rejectLabel: 'Batal',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await transactionApi.destroy(tx.id);
                toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Transaksi dipindahkan ke trash.', life: 2000 });
                detailDialogVisible.value = false;
                await Promise.all([fetchTransactions(), fetchSummary()]);
            } catch (error) {
                toast.add({
                    severity: 'error',
                    summary: 'Gagal',
                    detail: error.response?.data?.message || 'Tidak dapat menghapus.',
                    life: 3000,
                });
            }
        },
    });
}

async function handleRestore(tx) {
    try {
        await transactionApi.restore(tx.id);
        toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Transaksi di-restore.', life: 2000 });
        await Promise.all([fetchTransactions(), fetchSummary()]);
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || 'Tidak dapat me-restore.',
            life: 3000,
        });
    }
}

function handleForceDelete(tx) {
    confirm.require({
        message: `Hapus permanen "${tx.description}"? Aksi ini TIDAK bisa dibatalkan.`,
        header: 'Hapus Permanen',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Hapus Permanen',
        rejectLabel: 'Batal',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await transactionApi.forceDelete(tx.id);
                toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Transaksi dihapus permanen.', life: 2000 });
                await fetchTransactions();
            } catch (error) {
                toast.add({
                    severity: 'error',
                    summary: 'Gagal',
                    detail: error.response?.data?.message || 'Tidak dapat menghapus.',
                    life: 3000,
                });
            }
        },
    });
}

// ==================== METHODS: TRANSFER EDIT / DELETE ====================

/**
 * Buka dialog edit transfer. Pre-fill field dari transaksi terpilih
 * (amount/description/note/date — semua sama antara out & in).
 * Tampilkan info wallet asal/tujuan sebagai read-only.
 *
 * Jika user klik dari sisi transfer_out → pasangannya transfer_in,
 * dan sebaliknya. Kita panggil transferApi.show(groupId) untuk dapat
 * kedua nama wallet sekaligus (supaya "Dari" & "Ke" akurat).
 */
async function openEditTransferDialog(tx) {
    if (!tx?.transfer_group_id) return;

    editingTransferGroupId.value = tx.transfer_group_id;
    transferEditErrors.value = {};
    transferEditForm.value = {
        amount: parseFloat(tx.amount),
        description: tx.description || '',
        note: tx.note || '',
        transaction_date: tx.transaction_date ? new Date(tx.transaction_date) : new Date(),
    };
    // Default: asumsi tx yang dibuka bukan yang paling informatif — fetch
    // pasangannya supaya "Dari" & "Ke" benar.
    editingTransferContext.value = { fromWalletName: '-', toWalletName: '-' };
    detailDialogVisible.value = false;
    transferEditDialogVisible.value = true;

    try {
        const { data } = await transferApi.show(tx.transfer_group_id);
        const pair = data?.data || {};
        editingTransferContext.value = {
            fromWalletName: pair.out?.wallet?.name || '-',
            toWalletName: pair.in?.wallet?.name || '-',
        };
    } catch {
        // Kalau gagal fetch, form tetap bisa diisi — user bisa tetap edit amount/desc.
    }
}

/**
 * Submit edit transfer → PATCH /api/v1/transfers/{groupId}.
 * Validasi ringan di frontend, validasi final di backend (422 ditangkap).
 */
async function submitTransferEdit() {
    transferEditErrors.value = {};

    // Validasi ringan sisi client supaya UX responsif.
    if (!transferEditForm.value.amount || transferEditForm.value.amount <= 0) {
        transferEditErrors.value.amount = 'Jumlah harus lebih dari 0.';
    }
    if (!transferEditForm.value.description?.trim()) {
        transferEditErrors.value.description = 'Keterangan wajib diisi.';
    }
    if (Object.keys(transferEditErrors.value).length > 0) return;

    transferEditSubmitting.value = true;
    try {
        const payload = {
            amount: transferEditForm.value.amount,
            description: transferEditForm.value.description.trim(),
            note: transferEditForm.value.note?.trim() || null,
            transaction_date: transferEditForm.value.transaction_date instanceof Date
                ? formatDateISO(transferEditForm.value.transaction_date)
                : transferEditForm.value.transaction_date,
        };

        await transferApi.update(editingTransferGroupId.value, payload);
        toast.add({
            severity: 'success',
            summary: 'Berhasil',
            detail: 'Transfer diperbarui.',
            life: 2000,
        });
        transferEditDialogVisible.value = false;
        await Promise.all([fetchTransactions(), fetchSummary()]);
    } catch (error) {
        if (error.response?.status === 422) {
            const errors = error.response.data.errors || {};
            for (const key in errors) {
                transferEditErrors.value[key] = errors[key][0];
            }
            toast.add({
                severity: 'warn',
                summary: 'Validasi gagal',
                detail: error.response.data.message || 'Periksa kembali form.',
                life: 3500,
            });
        } else {
            toast.add({
                severity: 'error',
                summary: 'Gagal',
                detail: error.response?.data?.message || 'Tidak dapat memperbarui transfer.',
                life: 3000,
            });
        }
    } finally {
        transferEditSubmitting.value = false;
    }
}

/**
 * Hapus transfer → pakai endpoint transfer (cascade hapus kedua sisi),
 * BUKAN transactionApi.destroy (yang cuma hapus 1 row → meninggalkan
 * pasangan orphan di wallet satunya).
 */
function handleDeleteTransfer(tx) {
    if (!tx?.transfer_group_id) return;

    confirm.require({
        message: `Hapus transfer "${tx.description}"? Kedua sisi pasangan akan dihapus.`,
        header: 'Konfirmasi Hapus Transfer',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Hapus',
        rejectLabel: 'Batal',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await transferApi.destroy(tx.transfer_group_id);
                toast.add({
                    severity: 'success',
                    summary: 'Berhasil',
                    detail: 'Transfer dihapus (kedua sisi).',
                    life: 2000,
                });
                detailDialogVisible.value = false;
                await Promise.all([fetchTransactions(), fetchSummary()]);
            } catch (error) {
                toast.add({
                    severity: 'error',
                    summary: 'Gagal',
                    detail: error.response?.data?.message || 'Tidak dapat menghapus transfer.',
                    life: 3000,
                });
            }
        },
    });
}

// ==================== METHODS: DETAIL / ATTACHMENTS ====================

/**
 * Buka dialog detail — sekaligus fetch detail lengkap dari server
 * (berjaga-jaga attachments tidak ikut di response list).
 */
async function openDetailDialog(tx) {
    selectedTransaction.value = tx;
    detailDialogVisible.value = true;
    // Fetch detail lengkap (attachment, tag lengkap)
    try {
        const { data } = await transactionApi.show(tx.id);
        selectedTransaction.value = data.data;
    } catch {
        // Pakai data dari list saja kalau gagal
    }
}

function triggerFileInput() {
    fileInputRef.value?.click();
}

async function handleUploadAttachments(event) {
    const files = event.target.files;
    if (!files || files.length === 0) return;

    try {
        await transactionApi.uploadAttachments(selectedTransaction.value.id, files);
        toast.add({ severity: 'success', summary: 'Berhasil', detail: `${files.length} file diupload.`, life: 2000 });
        // Refresh detail
        const { data } = await transactionApi.show(selectedTransaction.value.id);
        selectedTransaction.value = data.data;
        // Reset input
        event.target.value = '';
        // Refresh list (supaya icon paperclip muncul)
        fetchTransactions();
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Upload gagal',
            detail: error.response?.data?.message || 'Pastikan file max 5MB & tipe JPG/PNG/WEBP/PDF.',
            life: 4000,
        });
    }
}

async function handleDownloadAttachment(att) {
    try {
        const response = await transactionApi.downloadAttachment(selectedTransaction.value.id, att.id);
        // Buat URL sementara dari Blob lalu trigger download browser
        const blob = new Blob([response.data], { type: att.file_type });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = att.file_name;
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
    } catch {
        toast.add({ severity: 'error', summary: 'Gagal', detail: 'Tidak dapat mendownload file.', life: 3000 });
    }
}

function handleDeleteAttachment(att) {
    confirm.require({
        message: `Hapus lampiran "${att.file_name}"?`,
        header: 'Hapus Lampiran',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Hapus',
        rejectLabel: 'Batal',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await transactionApi.deleteAttachment(selectedTransaction.value.id, att.id);
                // Hapus attachment dari state tanpa refetch seluruh data
                selectedTransaction.value.attachments = selectedTransaction.value.attachments.filter(
                    (a) => a.id !== att.id
                );
                toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Lampiran dihapus.', life: 2000 });
                fetchTransactions();
            } catch (error) {
                toast.add({
                    severity: 'error',
                    summary: 'Gagal',
                    detail: error.response?.data?.message || 'Tidak dapat menghapus lampiran.',
                    life: 3000,
                });
            }
        },
    });
}

// ==================== METHODS: TAG INLINE CREATE ====================

/**
 * Buat tag baru dari MultiSelect footer lalu auto-select.
 */
async function handleCreateTag() {
    const name = newTagName.value.trim();
    if (!name) return;

    creatingTag.value = true;
    try {
        const { data } = await tagApi.store({ name });
        const newTag = data.data;
        tagOptions.value.push(newTag);
        // Langsung pilih tag yang baru dibuat
        if (!form.tag_ids.includes(newTag.id)) {
            form.tag_ids.push(newTag.id);
        }
        newTagName.value = '';
        toast.add({ severity: 'success', summary: 'Berhasil', detail: `Tag "${name}" dibuat.`, life: 1500 });
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || error.response?.data?.errors?.name?.[0] || 'Tidak dapat membuat tag.',
            life: 3000,
        });
    } finally {
        creatingTag.value = false;
    }
}

// ==================== HELPERS ====================

function getWallet(id) {
    return walletOptions.value.find((w) => w.id === id);
}

/**
 * Format Date → "YYYY-MM-DD" (tanpa timezone shift).
 * Tidak pakai toISOString() karena itu konversi ke UTC yang bisa
 * bikin tanggal mundur sehari kalau user di GMT+7.
 */
function formatDateISO(date) {
    if (!(date instanceof Date)) return date;
    const y = date.getFullYear();
    const m = String(date.getMonth() + 1).padStart(2, '0');
    const d = String(date.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
}

/**
 * Format tanggal ke label manusiawi: "Hari Ini", "Kemarin", atau tanggal lengkap.
 */
function formatDateLabel(dateStr) {
    const date = new Date(dateStr);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const yesterday = new Date(today);
    yesterday.setDate(yesterday.getDate() - 1);

    const dateOnly = new Date(date);
    dateOnly.setHours(0, 0, 0, 0);

    if (dateOnly.getTime() === today.getTime()) return 'Hari Ini';
    if (dateOnly.getTime() === yesterday.getTime()) return 'Kemarin';

    return date.toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function formatFullDate(dateStr) {
    return new Date(dateStr).toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function formatFileSize(bytes) {
    if (!bytes) return '0 B';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

/**
 * Pilih ikon berdasarkan MIME type file.
 */
function getFileIcon(mimeType) {
    if (!mimeType) return 'pi pi-file';
    if (mimeType.startsWith('image/')) return 'pi pi-image';
    if (mimeType === 'application/pdf') return 'pi pi-file-pdf';
    return 'pi pi-file';
}
</script>
