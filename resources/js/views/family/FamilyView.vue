<!--
  ==========================================================================
  FamilyView — Halaman Manajemen Keluarga
  ==========================================================================

  Halaman ini memiliki 2 tampilan utama berdasarkan status user:

  A. USER BELUM PUNYA KELUARGA:
     - Form join keluarga via invite code (tampilan centered card)

  B. USER SUDAH PUNYA KELUARGA:
     - Header keluarga (gradient + nama + invite code)
     - Daftar anggota keluarga (card per anggota)
     - Pengajuan kepala keluarga (admin: review, member: ajukan)
     - Zona bahaya (keluar dari keluarga)

  LAYOUT:
  - Desktop: 2 kolom (info kiri, anggota kanan) untuk bagian atas
  - Mobile: stack vertikal
  - Semua section rounded-2xl dengan border konsisten
-->

<template>
  <div class="space-y-6 max-w-5xl">

    <!-- ============================================================ -->
    <!-- LOADING SKELETON                                             -->
    <!-- ============================================================ -->
    <template v-if="loading && authStore.hasFamily">
      <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 overflow-hidden animate-pulse">
        <div class="h-32 bg-surface-200 dark:bg-surface-800" />
        <div class="p-6 space-y-3">
          <div class="h-6 bg-surface-200 dark:bg-surface-700 rounded w-1/3" />
          <div class="h-4 bg-surface-200 dark:bg-surface-700 rounded w-1/2" />
        </div>
      </div>
    </template>

    <!-- ============================================================ -->
    <!-- STATE A: Belum punya keluarga — Form join                    -->
    <!-- ============================================================ -->
    <template v-else-if="!authStore.hasFamily">
      <div class="flex items-center justify-center min-h-[60vh]">
        <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 overflow-hidden max-w-md w-full">
          <!-- Header gradient -->
          <div class="h-28 bg-gradient-to-br from-teal-500 via-emerald-500 to-cyan-500 relative flex items-center justify-center">
            <div class="absolute inset-0 opacity-10"
              style="background-image: radial-gradient(circle at 2px 2px, white 1px, transparent 1px); background-size: 16px 16px;" />
            <div class="relative w-16 h-16 rounded-2xl bg-white/20 backdrop-blur-sm flex items-center justify-center">
              <i class="pi pi-users text-3xl text-white" />
            </div>
          </div>

          <div class="p-6">
            <h2 class="text-xl font-bold text-surface-800 dark:text-surface-100 text-center mb-1">
              Mulai dengan Keluarga
            </h2>
            <p class="text-sm text-surface-500 dark:text-surface-400 text-center mb-5">
              Gabung keluarga yang sudah ada atau buat baru
            </p>

            <!-- ====== Tab Switcher ====== -->
            <div class="flex rounded-xl bg-surface-100 dark:bg-surface-800 p-1 mb-5">
              <button
                @click="familyTab = 'join'"
                class="flex-1 py-2 px-3 rounded-lg text-sm font-medium transition-all"
                :class="familyTab === 'join'
                  ? 'bg-white dark:bg-surface-700 text-surface-800 dark:text-surface-100 shadow-sm'
                  : 'text-surface-500 dark:text-surface-400 hover:text-surface-700 dark:hover:text-surface-300'"
              >
                <i class="pi pi-sign-in text-xs mr-1.5" />Gabung
              </button>
              <button
                @click="familyTab = 'create'"
                class="flex-1 py-2 px-3 rounded-lg text-sm font-medium transition-all"
                :class="familyTab === 'create'
                  ? 'bg-white dark:bg-surface-700 text-surface-800 dark:text-surface-100 shadow-sm'
                  : 'text-surface-500 dark:text-surface-400 hover:text-surface-700 dark:hover:text-surface-300'"
              >
                <i class="pi pi-plus text-xs mr-1.5" />Buat Baru
              </button>
            </div>

            <!-- ====== Tab: Join Keluarga ====== -->
            <div v-if="familyTab === 'join'">
              <p class="text-xs text-surface-500 dark:text-surface-400 mb-4 leading-relaxed text-center">
                Masukkan kode invite 6 karakter dari kepala keluarga.
              </p>

              <form @submit.prevent="handleJoinFamily" class="space-y-4">
                <div>
                  <InputText
                    v-model="joinCode"
                    placeholder="Masukkan kode"
                    class="w-full !text-center !text-2xl !tracking-[0.4em] !uppercase !font-mono !py-3"
                    maxlength="6"
                    :invalid="!!joinError"
                  />
                  <small v-if="joinError" class="block mt-2 text-red-500 text-xs">{{ joinError }}</small>
                </div>

                <Button
                  type="submit"
                  label="Gabung Keluarga"
                  icon="pi pi-sign-in"
                  class="w-full"
                  :loading="joinLoading"
                />
              </form>
            </div>

            <!-- ====== Tab: Buat Keluarga Baru ====== -->
            <div v-else>
              <p class="text-xs text-surface-500 dark:text-surface-400 mb-4 leading-relaxed text-center">
                Buat keluarga baru dan kamu otomatis menjadi kepala keluarga (admin).
              </p>

              <form @submit.prevent="handleCreateFamily" class="space-y-4">
                <div>
                  <label class="block text-sm font-medium text-surface-700 dark:text-surface-300 mb-1.5">
                    Nama Keluarga <span class="text-red-400">*</span>
                  </label>
                  <InputText
                    v-model="createFamilyName"
                    placeholder="Contoh: Keluarga Budiman"
                    class="w-full"
                    :invalid="!!createError"
                  />
                  <small v-if="createError" class="block mt-1.5 text-red-500 text-xs">{{ createError }}</small>
                </div>

                <Button
                  type="submit"
                  label="Buat Keluarga"
                  icon="pi pi-plus"
                  class="w-full"
                  :loading="createLoading"
                />
              </form>

              <!-- Info tambahan -->
              <div class="mt-4 p-3 rounded-lg bg-teal-50/50 dark:bg-teal-500/5 border border-teal-100 dark:border-teal-500/10">
                <div class="flex items-start gap-2">
                  <i class="pi pi-info-circle text-xs text-teal-600 dark:text-teal-400 mt-0.5 shrink-0" />
                  <p class="text-[11px] text-teal-700 dark:text-teal-400 leading-relaxed">
                    Sebagai kepala keluarga, kamu bisa mengundang anggota lain menggunakan kode invite, mengelola dompet, dan mengatur budget.
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- ============================================================ -->
    <!-- STATE B: Sudah punya keluarga                                -->
    <!-- ============================================================ -->
    <template v-else>

      <!-- ============================================================ -->
      <!-- HEADER KELUARGA — Gradient card dengan nama + invite code    -->
      <!-- ============================================================ -->
      <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700">
        <!-- Gradient banner (tidak pakai overflow-hidden agar konten di bawah tidak terpotong) -->
        <div class="h-28 bg-gradient-to-br from-teal-500 via-emerald-500 to-cyan-600 relative rounded-t-2xl overflow-hidden">
          <!-- Pattern overlay -->
          <div class="absolute inset-0 opacity-[0.07]"
            style="background-image: radial-gradient(circle at 2px 2px, white 1.5px, transparent 1px); background-size: 20px 20px;" />
          <!-- Decorative circles -->
          <div class="absolute -top-6 -right-6 w-28 h-28 rounded-full bg-white/5" />
          <div class="absolute -bottom-8 -left-4 w-24 h-24 rounded-full bg-white/5" />
        </div>

        <!-- Content area (overlapping banner) -->
        <div class="px-6 pb-6 -mt-10 relative">
          <div class="flex flex-col gap-5">
            <!-- Baris 1: Icon + Info Keluarga -->
            <div class="flex items-end gap-4">
              <!-- Family icon -->
              <div class="w-16 h-16 rounded-2xl bg-white dark:bg-surface-800 border-4 border-white dark:border-surface-900 shadow-lg flex items-center justify-center shrink-0">
                <i class="pi pi-home text-2xl text-teal-600 dark:text-teal-400" />
              </div>

              <div class="flex-1 min-w-0 pb-0.5">
                <!-- Nama keluarga (editable untuk admin) -->
                <div class="flex items-center gap-2">
                  <h2 v-if="!editingName" class="text-xl font-bold text-surface-800 dark:text-surface-100 truncate">
                    {{ familyData?.name || 'Keluarga' }}
                  </h2>
                  <!-- Inline edit nama -->
                  <div v-else class="flex items-center gap-2">
                    <InputText
                      v-model="editNameValue"
                      class="!text-lg !font-bold"
                      size="small"
                      autofocus
                      @keyup.enter="handleUpdateName"
                      @keyup.escape="editingName = false"
                    />
                    <Button icon="pi pi-check" text rounded size="small" severity="success" @click="handleUpdateName" />
                    <Button icon="pi pi-times" text rounded size="small" severity="secondary" @click="editingName = false" />
                  </div>
                  <!-- Tombol edit (admin only) -->
                  <button
                    v-if="authStore.isAdmin && !editingName"
                    @click="startEditName"
                    class="p-1.5 rounded-lg text-surface-400 hover:text-teal-600 dark:hover:text-teal-400 hover:bg-teal-50 dark:hover:bg-teal-500/10 transition-all"
                    v-tooltip.top="'Edit nama keluarga'"
                  >
                    <i class="pi pi-pencil text-xs" />
                  </button>
                </div>
                <p class="text-sm text-surface-500 dark:text-surface-400 mt-0.5">
                  <i class="pi pi-users text-xs mr-1" />
                  {{ familyData?.members?.length || 0 }} anggota keluarga
                </p>
              </div>
            </div>

            <!-- Baris 2: Invite Code Card -->
            <!-- Dark mode: pakai bg solid surface-900 + border teal halus supaya lebih kontras & tidak "pudar" -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 p-4 rounded-xl bg-surface-50 dark:bg-surface-900 border border-surface-200 dark:border-teal-500/25 shadow-sm dark:shadow-teal-500/5">
              <div class="flex items-center gap-3 flex-1 min-w-0">
                <!-- Icon container — background teal lebih solid di dark mode biar menyala -->
                <div class="w-9 h-9 rounded-lg bg-teal-100 dark:bg-teal-500/20 ring-1 ring-transparent dark:ring-teal-500/30 flex items-center justify-center shrink-0">
                  <i class="pi pi-key text-sm text-teal-600 dark:text-teal-300" />
                </div>
                <div class="min-w-0">
                  <!-- Label — dinaikan ke surface-300 di dark mode biar mudah dibaca -->
                  <p class="text-[11px] uppercase tracking-wider font-semibold text-surface-500 dark:text-teal-300/80">
                    Kode Invite
                  </p>
                  <!-- Kode — tetap putih terang di dark mode, tracking lebar untuk keterbacaan -->
                  <p class="font-mono text-2xl font-bold tracking-[0.3em] text-surface-900 dark:text-white mt-0.5 select-all">
                    {{ familyData?.invite_code || '------' }}
                  </p>
                </div>
              </div>

              <div class="flex items-center gap-1.5 shrink-0">
                <!-- Tombol salin kode -->
                <Button
                  icon="pi pi-copy"
                  label="Salin"
                  text
                  size="small"
                  @click="copyInviteCode"
                />
                <!-- Tombol regenerate (admin only) -->
                <Button
                  v-if="authStore.isAdmin"
                  icon="pi pi-refresh"
                  label="Buat Baru"
                  text
                  size="small"
                  severity="warn"
                  :loading="regenerating"
                  @click="handleRegenerateCode"
                />
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- DAFTAR ANGGOTA KELUARGA                                      -->
      <!-- ============================================================ -->
      <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700">
        <!-- Section header -->
        <div class="flex items-center justify-between p-6 pb-0">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-teal-50 dark:bg-teal-500/10 flex items-center justify-center">
              <i class="pi pi-users text-teal-600 dark:text-teal-400" />
            </div>
            <div>
              <h3 class="text-base font-semibold text-surface-800 dark:text-surface-100">
                Anggota Keluarga
              </h3>
              <p class="text-xs text-surface-500 dark:text-surface-400">
                {{ familyData?.members?.length || 0 }} orang terdaftar
              </p>
            </div>
          </div>
        </div>

        <!-- Daftar anggota -->
        <div class="p-4">
          <div class="divide-y divide-surface-100 dark:divide-surface-800">
            <div
              v-for="(member, index) in sortedMembers"
              :key="member.id"
              class="flex items-center gap-4 px-4 py-3.5 transition-colors"
              :class="member.user_id === authStore.user?.id
                ? 'bg-teal-50/60 dark:bg-teal-500/[0.04]'
                : 'hover:bg-surface-50/80 dark:hover:bg-surface-800/40'"
            >
              <!-- Nomor urut + Avatar -->
              <div class="relative">
                <div
                  class="w-11 h-11 rounded-xl overflow-hidden flex items-center justify-center shrink-0"
                  :class="member.role === 'admin'
                    ? 'bg-amber-100 dark:bg-amber-500/15'
                    : member.user_id === authStore.user?.id
                      ? 'bg-teal-100 dark:bg-teal-500/15'
                      : 'bg-surface-100 dark:bg-surface-800'"
                >
                  <img v-if="member.avatar" :src="`/storage/${member.avatar}`" alt="" class="w-full h-full object-cover" />
                  <i v-else class="pi pi-user"
                    :class="member.role === 'admin'
                      ? 'text-amber-600 dark:text-amber-400'
                      : member.user_id === authStore.user?.id
                        ? 'text-teal-600 dark:text-teal-400'
                        : 'text-surface-400 dark:text-surface-500'" />
                </div>
                <!-- Crown badge untuk admin -->
                <div v-if="member.role === 'admin'"
                  class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-amber-400 flex items-center justify-center shadow-sm">
                  <i class="pi pi-crown text-[9px] text-white" />
                </div>
              </div>

              <!-- Info anggota -->
              <div class="flex-1 min-w-0">
                <div class="flex items-center gap-2">
                  <span class="text-sm font-semibold text-surface-800 dark:text-surface-100 truncate">
                    {{ member.name }}
                  </span>
                  <!-- Label "Kamu" -->
                  <span v-if="member.user_id === authStore.user?.id"
                    class="text-[10px] font-semibold px-1.5 py-0.5 rounded-md bg-teal-100 text-teal-700 dark:bg-teal-500/15 dark:text-teal-400">
                    Kamu
                  </span>
                </div>
                <p class="text-xs text-surface-500 dark:text-surface-400 truncate mt-0.5">
                  {{ member.email }}
                </p>
              </div>

              <!-- Role badge / selector + aksi -->
              <div class="flex items-center gap-2 shrink-0">
                <!-- Admin bisa ubah role member lain (bukan diri sendiri) -->
                <Select
                  v-if="authStore.isAdmin && member.user_id !== authStore.user?.id"
                  :model-value="member.role"
                  @update:model-value="(val) => handleChangeRole(member, val)"
                  :options="roleOptions"
                  option-label="label"
                  option-value="value"
                  class="w-32"
                  size="small"
                />
                <!-- Badge statis untuk diri sendiri atau jika bukan admin -->
                <span v-else
                  class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 rounded-lg"
                  :class="roleBadgeClass(member.role)">
                  <i :class="roleIcon(member.role)" class="text-[10px]" />
                  {{ roleLabel(member.role) }}
                </span>

                <!-- Tombol keluarkan (admin only, bukan diri sendiri, bukan admin lain) -->
                <Button
                  v-if="authStore.isAdmin && member.user_id !== authStore.user?.id && member.role !== 'admin'"
                  icon="pi pi-user-minus"
                  text
                  rounded
                  size="small"
                  severity="danger"
                  v-tooltip.top="'Keluarkan dari keluarga'"
                  @click="confirmRemoveMember(member)"
                />
              </div>
            </div>
          </div>

          <!-- Kosong (seharusnya tidak terjadi) -->
          <div v-if="!familyData?.members?.length"
            class="py-12 text-center text-surface-400 dark:text-surface-500">
            <i class="pi pi-users text-3xl mb-2 block" />
            <p class="text-sm">Belum ada anggota.</p>
          </div>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- PENGAJUAN KEPALA KELUARGA — ADMIN VIEW                       -->
      <!-- Ditampilkan jika ada pengajuan pending                       -->
      <!-- ============================================================ -->
      <div v-if="authStore.isAdmin && pendingRequests.length > 0"
        class="bg-white dark:bg-surface-900 rounded-2xl border border-amber-200 dark:border-amber-500/20 overflow-hidden">
        <!-- Accent bar atas -->
        <div class="h-1 bg-gradient-to-r from-amber-400 to-orange-400" />

        <div class="p-6">
          <div class="flex items-center gap-3 mb-5">
            <div class="relative">
              <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center">
                <i class="pi pi-bell text-amber-600 dark:text-amber-400" />
              </div>
              <!-- Notification dot -->
              <div class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-amber-500 flex items-center justify-center">
                <span class="text-[9px] font-bold text-white">{{ pendingRequests.length }}</span>
              </div>
            </div>
            <div>
              <h3 class="text-base font-semibold text-surface-800 dark:text-surface-100">
                Pengajuan Masuk
              </h3>
              <p class="text-xs text-surface-500 dark:text-surface-400">
                Ada anggota yang ingin menjadi kepala keluarga
              </p>
            </div>
          </div>

          <div class="space-y-3">
            <div
              v-for="req in pendingRequests"
              :key="req.id"
              class="p-4 rounded-xl border border-surface-100 dark:border-surface-800 bg-surface-50/50 dark:bg-surface-800/30"
            >
              <!-- Info pemohon -->
              <div class="flex items-center gap-3 mb-3">
                <div class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-500/15 flex items-center justify-center shrink-0">
                  <i class="pi pi-user text-amber-600 dark:text-amber-400" />
                </div>
                <div class="flex-1 min-w-0">
                  <p class="text-sm font-semibold text-surface-800 dark:text-surface-100 truncate">
                    {{ req.requester?.name }}
                  </p>
                  <p class="text-xs text-surface-500 dark:text-surface-400 truncate">
                    {{ req.requester?.email }}
                  </p>
                </div>
                <span class="text-[10px] font-semibold px-2 py-1 rounded-md bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400 shrink-0">
                  <i class="pi pi-clock text-[9px] mr-1" />Menunggu
                </span>
              </div>

              <!-- Alasan pengajuan -->
              <div v-if="req.reason" class="mb-3 p-3 rounded-lg bg-surface-100/50 dark:bg-surface-800/50">
                <p class="text-[11px] uppercase tracking-wider font-semibold text-surface-400 dark:text-surface-500 mb-1">Alasan</p>
                <p class="text-sm text-surface-600 dark:text-surface-300 italic leading-relaxed">
                  "{{ req.reason }}"
                </p>
              </div>

              <!-- Catatan admin + tombol aksi -->
              <div class="flex flex-col sm:flex-row gap-3">
                <InputText
                  v-model="adminNotes[req.id]"
                  placeholder="Catatan balasan (opsional)..."
                  size="small"
                  class="flex-1"
                />
                <div class="flex items-center gap-2 shrink-0">
                  <Button
                    icon="pi pi-check"
                    label="Setujui"
                    size="small"
                    severity="success"
                    :loading="processingId === req.id"
                    @click="handleApprove(req)"
                  />
                  <Button
                    icon="pi pi-times"
                    label="Tolak"
                    size="small"
                    severity="danger"
                    outlined
                    :loading="processingId === req.id"
                    @click="handleReject(req)"
                  />
                </div>
              </div>

              <!-- Peringatan role swap -->
              <div class="mt-3 flex items-start gap-2 p-2.5 rounded-lg bg-amber-50/50 dark:bg-amber-500/5">
                <i class="pi pi-info-circle text-xs text-amber-500 mt-0.5 shrink-0" />
                <p class="text-[11px] text-amber-600 dark:text-amber-400 leading-relaxed">
                  Jika disetujui, <strong>{{ req.requester?.name }}</strong> akan menjadi kepala keluarga dan kamu akan menjadi anggota biasa.
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- PENGAJUAN KEPALA KELUARGA — MEMBER/VIEWER VIEW               -->
      <!-- ============================================================ -->
      <div v-if="!authStore.isAdmin"
        class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 overflow-hidden">
        <!-- Accent bar -->
        <div class="h-1 bg-gradient-to-r from-indigo-400 to-violet-400" />

        <div class="p-6">
          <div class="flex items-center gap-3 mb-5">
            <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-500/10 flex items-center justify-center">
              <i class="pi pi-crown text-indigo-600 dark:text-indigo-400" />
            </div>
            <div>
              <h3 class="text-base font-semibold text-surface-800 dark:text-surface-100">
                Ingin Jadi Kepala Keluarga?
              </h3>
              <p class="text-xs text-surface-500 dark:text-surface-400">
                Ajukan diri untuk mengelola keluarga sebagai admin
              </p>
            </div>
          </div>

          <!-- Status: Pengajuan sedang pending -->
          <div v-if="myPendingRequest"
            class="p-4 rounded-xl bg-amber-50 dark:bg-amber-500/5 border border-amber-200 dark:border-amber-500/15">
            <div class="flex items-start gap-3">
              <div class="w-9 h-9 rounded-lg bg-amber-100 dark:bg-amber-500/15 flex items-center justify-center shrink-0 mt-0.5">
                <i class="pi pi-clock text-sm text-amber-600 dark:text-amber-400" />
              </div>
              <div class="flex-1">
                <p class="text-sm font-semibold text-amber-700 dark:text-amber-400">
                  Menunggu Persetujuan
                </p>
                <p class="text-xs text-surface-500 dark:text-surface-400 mt-1 leading-relaxed">
                  Pengajuanmu sedang ditinjau oleh kepala keluarga. Kamu akan mendapat kabar setelah diproses.
                </p>
                <p v-if="myPendingRequest.reason" class="text-xs text-surface-400 dark:text-surface-500 mt-2 italic">
                  Alasanmu: "{{ myPendingRequest.reason }}"
                </p>
                <Button
                  icon="pi pi-times"
                  label="Batalkan Pengajuan"
                  size="small"
                  severity="secondary"
                  outlined
                  class="mt-3"
                  @click="handleCancelRequest"
                />
              </div>
            </div>
          </div>

          <!-- Status: Pengajuan terakhir ditolak -->
          <div v-if="myLastRejected && !myPendingRequest"
            class="p-4 rounded-xl bg-red-50 dark:bg-red-500/5 border border-red-200 dark:border-red-500/15 mb-4">
            <div class="flex items-start gap-3">
              <div class="w-9 h-9 rounded-lg bg-red-100 dark:bg-red-500/15 flex items-center justify-center shrink-0 mt-0.5">
                <i class="pi pi-times-circle text-sm text-red-600 dark:text-red-400" />
              </div>
              <div>
                <p class="text-sm font-semibold text-red-700 dark:text-red-400">
                  Pengajuan Terakhir Ditolak
                </p>
                <p v-if="myLastRejected.admin_note" class="text-xs text-surface-500 dark:text-surface-400 mt-1">
                  Catatan admin: "{{ myLastRejected.admin_note }}"
                </p>
                <p v-else class="text-xs text-surface-500 dark:text-surface-400 mt-1">
                  Tidak ada catatan dari admin. Kamu bisa mengajukan kembali.
                </p>
              </div>
            </div>
          </div>

          <!-- Form ajukan (hanya jika belum ada pending) -->
          <form v-if="!myPendingRequest" @submit.prevent="handleSubmitRequest" class="space-y-4">
            <div>
              <label class="block text-sm font-medium text-surface-600 dark:text-surface-400 mb-1.5">
                Alasan pengajuan <span class="text-surface-400 font-normal">(opsional)</span>
              </label>
              <Textarea
                v-model="requestReason"
                placeholder="Contoh: Saya ingin membantu mengelola keuangan keluarga..."
                rows="3"
                class="w-full"
                :maxlength="500"
              />
              <p class="text-[11px] text-surface-400 mt-1 text-right">
                {{ requestReason.length }}/500
              </p>
            </div>
            <Button
              type="submit"
              icon="pi pi-send"
              label="Kirim Pengajuan"
              :loading="requestSubmitting"
              class="w-full sm:w-auto"
            />
          </form>
        </div>
      </div>

      <!-- ============================================================ -->
      <!-- ZONA BAHAYA — Keluar dari keluarga                           -->
      <!-- ============================================================ -->
      <div class="bg-white dark:bg-surface-900 rounded-2xl border border-red-200/60 dark:border-red-500/15 overflow-hidden">
        <div class="h-0.5 bg-gradient-to-r from-red-400 to-rose-400" />
        <div class="p-6">
          <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
              <div class="w-10 h-10 rounded-xl bg-red-50 dark:bg-red-500/10 flex items-center justify-center shrink-0">
                <i class="pi pi-sign-out text-red-500 dark:text-red-400" />
              </div>
              <div>
                <h3 class="text-sm font-semibold text-red-600 dark:text-red-400">Keluar dari Keluarga</h3>
                <p class="text-xs text-surface-500 dark:text-surface-400 mt-0.5">
                  Kamu bisa join lagi nanti menggunakan kode invite.
                </p>
              </div>
            </div>
            <Button
              label="Keluar"
              icon="pi pi-sign-out"
              severity="danger"
              outlined
              size="small"
              @click="confirmLeaveFamily"
            />
          </div>
        </div>
      </div>

    </template>

    <!-- ============================================================ -->
    <!-- Toast & Confirm Dialog                                       -->
    <!-- ============================================================ -->
    <Toast position="top-right" />
    <ConfirmDialog />

  </div>
</template>

<script setup>
/**
 * ==========================================================================
 * SCRIPT SETUP — Logic Halaman Keluarga
 * ==========================================================================
 *
 * Mengelola semua interaksi di halaman keluarga:
 * - Join keluarga via invite code
 * - Edit nama keluarga (admin)
 * - Salin & regenerate invite code
 * - Ubah role anggota (admin)
 * - Keluarkan anggota (admin)
 * - Pengajuan jadi kepala keluarga (member/viewer)
 * - Approve/reject pengajuan (admin)
 * - Keluar dari keluarga
 */

import { ref, computed, onMounted } from 'vue';
import { useAuthStore } from '@/stores/auth';
import { familyApi } from '@/api/family';
import { roleRequestApi } from '@/api/roleRequest';
import { useToast } from 'primevue/usetoast';
import { useConfirm } from 'primevue/useconfirm';
import InputText from 'primevue/inputtext';
import Button from 'primevue/button';
import Select from 'primevue/select';
import Textarea from 'primevue/textarea';
import Toast from 'primevue/toast';
import ConfirmDialog from 'primevue/confirmdialog';

// ==================== COMPOSABLES & STORES ====================

const authStore = useAuthStore();
const toast = useToast();
const confirm = useConfirm();

// ==================== STATE ====================

/** Data keluarga yang diambil dari API */
const familyData = ref(null);

/** Loading state saat fetch data keluarga */
const loading = ref(false);

// ==================== COMPUTED ====================

/**
 * Daftar anggota yang sudah diurutkan:
 * 1. Admin di posisi teratas
 * 2. User yang sedang login di posisi kedua
 * 3. Sisanya berdasarkan nama
 */
const sortedMembers = computed(() => {
    if (!familyData.value?.members) return [];
    return [...familyData.value.members].sort((a, b) => {
        // Admin selalu paling atas
        if (a.role === 'admin' && b.role !== 'admin') return -1;
        if (b.role === 'admin' && a.role !== 'admin') return 1;
        // User login di posisi kedua
        if (a.user_id === authStore.user?.id) return -1;
        if (b.user_id === authStore.user?.id) return 1;
        // Sisanya berdasarkan nama
        return (a.name || '').localeCompare(b.name || '');
    });
});

// ==================== FETCH FAMILY DATA ====================

/**
 * Ambil detail keluarga dari API.
 * Dipanggil saat halaman di-mount dan setelah aksi yang mengubah data.
 */
async function fetchFamily() {
    if (!authStore.hasFamily) return;
    loading.value = true;
    try {
        const response = await familyApi.show();
        familyData.value = response.data.data;
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: 'Tidak dapat memuat data keluarga.',
            life: 5000,
        });
    } finally {
        loading.value = false;
    }
}

// ==================== TAB STATE (untuk user tanpa keluarga) ====================

/** Tab aktif: 'join' (gabung) atau 'create' (buat baru) */
const familyTab = ref('join');

// ==================== JOIN FAMILY ====================

const joinCode = ref('');
const joinError = ref('');
const joinLoading = ref(false);

async function handleJoinFamily() {
    joinError.value = '';
    if (!joinCode.value || joinCode.value.length !== 6) {
        joinError.value = 'Kode invite harus 6 karakter.';
        return;
    }

    joinLoading.value = true;
    try {
        const response = await familyApi.join(joinCode.value);
        toast.add({
            severity: 'success',
            summary: 'Berhasil',
            detail: response.data.message,
            life: 3000,
        });

        // Refresh data user (sekarang punya family) dan muat data keluarga
        await authStore.fetchUser();
        await fetchFamily();
        await fetchRoleRequests();
        joinCode.value = '';
    } catch (error) {
        const msg = error.response?.data?.message || 'Kode invite tidak valid.';
        joinError.value = msg;
    } finally {
        joinLoading.value = false;
    }
}

// ==================== CREATE FAMILY ====================

const createFamilyName = ref('');
const createError = ref('');
const createLoading = ref(false);

/**
 * Buat keluarga baru.
 * User otomatis jadi admin (kepala keluarga) setelah berhasil.
 */
async function handleCreateFamily() {
    createError.value = '';
    if (!createFamilyName.value.trim()) {
        createError.value = 'Nama keluarga wajib diisi.';
        return;
    }

    createLoading.value = true;
    try {
        const response = await familyApi.create(createFamilyName.value.trim());
        toast.add({
            severity: 'success',
            summary: 'Berhasil',
            detail: response.data.message,
            life: 4000,
        });

        // Refresh data user (sekarang punya family) dan muat data keluarga
        await authStore.fetchUser();
        await fetchFamily();
        await fetchRoleRequests();
        createFamilyName.value = '';
    } catch (error) {
        const msg = error.response?.data?.message || 'Gagal membuat keluarga.';
        createError.value = msg;
    } finally {
        createLoading.value = false;
    }
}

// ==================== EDIT NAMA KELUARGA ====================

const editingName = ref(false);
const editNameValue = ref('');

function startEditName() {
    editNameValue.value = familyData.value?.name || '';
    editingName.value = true;
}

async function handleUpdateName() {
    if (!editNameValue.value.trim()) return;
    try {
        await familyApi.update({ name: editNameValue.value.trim() });
        editingName.value = false;
        toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Nama keluarga diperbarui.', life: 3000 });
        await fetchFamily();
        await authStore.fetchUser();
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || 'Gagal memperbarui nama.',
            life: 5000,
        });
    }
}

// ==================== KODE INVITE ====================

const regenerating = ref(false);

/** Salin kode invite ke clipboard */
async function copyInviteCode() {
    const code = familyData.value?.invite_code;
    if (!code) return;
    try {
        await navigator.clipboard.writeText(code);
        toast.add({ severity: 'info', summary: 'Disalin!', detail: `Kode ${code} disalin ke clipboard.`, life: 2000 });
    } catch {
        toast.add({ severity: 'warn', summary: 'Gagal', detail: 'Tidak bisa menyalin. Coba manual.', life: 3000 });
    }
}

/** Regenerate kode invite (admin only) */
async function handleRegenerateCode() {
    confirm.require({
        message: 'Kode invite lama akan tidak berlaku lagi. Lanjutkan?',
        header: 'Buat Kode Baru',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Ya, buat baru',
        rejectLabel: 'Batal',
        accept: async () => {
            regenerating.value = true;
            try {
                const response = await familyApi.regenerateCode();
                toast.add({
                    severity: 'success',
                    summary: 'Berhasil',
                    detail: `Kode baru: ${response.data.data.invite_code}`,
                    life: 5000,
                });
                await fetchFamily();
            } catch (error) {
                toast.add({
                    severity: 'error',
                    summary: 'Gagal',
                    detail: error.response?.data?.message || 'Gagal membuat kode baru.',
                    life: 5000,
                });
            } finally {
                regenerating.value = false;
            }
        },
    });
}

// ==================== ROLE MANAGEMENT ====================

const roleOptions = [
    { label: 'Admin', value: 'admin' },
    { label: 'Anggota', value: 'member' },
    { label: 'Pengamat', value: 'viewer' },
];

/** Ubah role anggota */
async function handleChangeRole(member, newRole) {
    if (member.role === newRole) return;
    try {
        await familyApi.updateRole(member.id, newRole);
        toast.add({
            severity: 'success',
            summary: 'Berhasil',
            detail: `Role ${member.name} diubah menjadi ${roleLabel(newRole)}.`,
            life: 3000,
        });
        await fetchFamily();
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || 'Gagal mengubah role.',
            life: 5000,
        });
    }
}

/** Konfirmasi keluarkan anggota */
function confirmRemoveMember(member) {
    confirm.require({
        message: `Yakin ingin mengeluarkan ${member.name} dari keluarga?`,
        header: 'Keluarkan Anggota',
        icon: 'pi pi-user-minus',
        acceptLabel: 'Ya, keluarkan',
        rejectLabel: 'Batal',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                await familyApi.removeMember(member.id);
                toast.add({
                    severity: 'success',
                    summary: 'Berhasil',
                    detail: `${member.name} telah dikeluarkan dari keluarga.`,
                    life: 3000,
                });
                await fetchFamily();
            } catch (error) {
                toast.add({
                    severity: 'error',
                    summary: 'Gagal',
                    detail: error.response?.data?.message || 'Gagal mengeluarkan anggota.',
                    life: 5000,
                });
            }
        },
    });
}

// ==================== LEAVE FAMILY ====================

/** Konfirmasi keluar dari keluarga */
function confirmLeaveFamily() {
    confirm.require({
        message: 'Yakin ingin keluar dari keluarga ini? Kamu bisa join lagi nanti menggunakan kode invite.',
        header: 'Keluar dari Keluarga',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Ya, keluar',
        rejectLabel: 'Batal',
        acceptClass: 'p-button-danger',
        accept: async () => {
            try {
                const response = await familyApi.leave();
                toast.add({
                    severity: 'success',
                    summary: 'Berhasil',
                    detail: response.data.message,
                    life: 3000,
                });
                await authStore.fetchUser();
                familyData.value = null;
            } catch (error) {
                toast.add({
                    severity: 'error',
                    summary: 'Gagal',
                    detail: error.response?.data?.message || 'Gagal keluar dari keluarga.',
                    life: 5000,
                });
            }
        },
    });
}

// ==================== ROLE REQUESTS ====================

/** Daftar pengajuan role */
const roleRequests = ref([]);

/** Catatan admin per pengajuan (key: request id) */
const adminNotes = ref({});

/** ID pengajuan yang sedang diproses */
const processingId = ref(null);

/** Alasan pengajuan (untuk member/viewer) */
const requestReason = ref('');

/** Loading saat mengirim pengajuan */
const requestSubmitting = ref(false);

/** Pengajuan pending milik user saat ini */
const myPendingRequest = computed(() =>
    roleRequests.value.find(r => r.status === 'pending')
);

/** Pengajuan terakhir yang ditolak */
const myLastRejected = computed(() =>
    roleRequests.value.find(r => r.status === 'rejected')
);

/** Pengajuan pending untuk admin */
const pendingRequests = computed(() =>
    roleRequests.value.filter(r => r.status === 'pending')
);

/**
 * Ambil daftar role requests dari API.
 * Admin: semua pengajuan. Member: pengajuan sendiri.
 */
async function fetchRoleRequests() {
    if (!authStore.hasFamily) return;
    try {
        const response = authStore.isAdmin
            ? await roleRequestApi.index()
            : await roleRequestApi.myRequest();
        roleRequests.value = response.data.data;
    } catch {
        // Data sekunder — tidak perlu toast error
    }
}

/** Kirim pengajuan jadi admin */
async function handleSubmitRequest() {
    requestSubmitting.value = true;
    try {
        await roleRequestApi.store({ reason: requestReason.value || null });
        toast.add({
            severity: 'success',
            summary: 'Terkirim',
            detail: 'Pengajuan berhasil dikirim. Menunggu persetujuan kepala keluarga.',
            life: 4000,
        });
        requestReason.value = '';
        await fetchRoleRequests();
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || 'Gagal mengirim pengajuan.',
            life: 5000,
        });
    } finally {
        requestSubmitting.value = false;
    }
}

/** Batalkan pengajuan pending */
async function handleCancelRequest() {
    if (!myPendingRequest.value) return;
    try {
        await roleRequestApi.cancel(myPendingRequest.value.id);
        toast.add({
            severity: 'info',
            summary: 'Dibatalkan',
            detail: 'Pengajuan berhasil dibatalkan.',
            life: 3000,
        });
        await fetchRoleRequests();
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || 'Gagal membatalkan pengajuan.',
            life: 5000,
        });
    }
}

/** Admin approve pengajuan — role swap */
async function handleApprove(req) {
    confirm.require({
        message: `Jika disetujui, "${req.requester?.name}" akan menjadi kepala keluarga dan kamu akan menjadi anggota biasa. Lanjutkan?`,
        header: 'Setujui Pengajuan?',
        icon: 'pi pi-exclamation-triangle',
        acceptLabel: 'Ya, setujui',
        rejectLabel: 'Batal',
        acceptClass: 'p-button-success',
        accept: async () => {
            processingId.value = req.id;
            try {
                const response = await roleRequestApi.approve(req.id, {
                    admin_note: adminNotes.value[req.id] || null,
                });
                toast.add({
                    severity: 'success',
                    summary: 'Disetujui',
                    detail: response.data.message,
                    life: 5000,
                });
                await authStore.fetchUser();
                await fetchFamily();
                await fetchRoleRequests();
            } catch (error) {
                toast.add({
                    severity: 'error',
                    summary: 'Gagal',
                    detail: error.response?.data?.message || 'Gagal menyetujui pengajuan.',
                    life: 5000,
                });
            } finally {
                processingId.value = null;
            }
        },
    });
}

/** Admin reject pengajuan */
async function handleReject(req) {
    processingId.value = req.id;
    try {
        const response = await roleRequestApi.reject(req.id, {
            admin_note: adminNotes.value[req.id] || null,
        });
        toast.add({
            severity: 'info',
            summary: 'Ditolak',
            detail: response.data.message,
            life: 3000,
        });
        await fetchRoleRequests();
    } catch (error) {
        toast.add({
            severity: 'error',
            summary: 'Gagal',
            detail: error.response?.data?.message || 'Gagal menolak pengajuan.',
            life: 5000,
        });
    } finally {
        processingId.value = null;
    }
}

// ==================== HELPERS ====================

/** Class CSS untuk badge role */
function roleBadgeClass(role) {
    const map = {
        admin: 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-400 border border-amber-200 dark:border-amber-500/20',
        member: 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-400 border border-blue-200 dark:border-blue-500/20',
        viewer: 'bg-surface-50 text-surface-600 dark:bg-surface-800 dark:text-surface-400 border border-surface-200 dark:border-surface-700',
    };
    return map[role] || map.viewer;
}

/** Ikon untuk setiap role */
function roleIcon(role) {
    const map = {
        admin: 'pi pi-crown',
        member: 'pi pi-user',
        viewer: 'pi pi-eye',
    };
    return map[role] || 'pi pi-user';
}

/** Label Indonesia untuk role */
function roleLabel(role) {
    const map = { admin: 'Kepala Keluarga', member: 'Anggota', viewer: 'Pengamat' };
    return map[role] || role;
}

// ==================== LIFECYCLE ====================

onMounted(() => {
    fetchFamily();
    fetchRoleRequests();
});
</script>
