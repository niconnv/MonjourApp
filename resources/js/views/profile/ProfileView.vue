<!--
  ==========================================================================
  ProfileView — Halaman Profil User
  ==========================================================================

  Halaman untuk mengelola profil user yang sedang login.
  Terdiri dari 3 section:
  1. Kartu profil: avatar, nama, email, role
  2. Form edit profil: nama, email, timezone, bahasa, tema
  3. Form ubah password: password lama + password baru

  FLOW UPLOAD AVATAR:
  1. Klik area avatar → input file terbuka
  2. Pilih gambar → preview muncul
  3. File dikirim ke server via profileApi.uploadAvatar()
  4. Jika berhasil → avatar diperbarui, fetchUser() dipanggil

  FLOW UPDATE PROFIL:
  1. User edit field yang diinginkan
  2. Klik "Simpan Perubahan" → profileApi.update() dipanggil
  3. Jika berhasil → data user di store diperbarui

  FLOW UBAH PASSWORD:
  1. User isi password lama + baru + konfirmasi
  2. Klik "Ubah Password" → profileApi.changePassword() dipanggil
  3. Jika berhasil → form di-reset, toast sukses muncul
-->

<template>
  <div class="space-y-6 max-w-4xl">

    <!-- ============================================================== -->
    <!-- SECTION 1: Kartu Profil — Avatar + Info Singkat                -->
    <!-- ============================================================== -->
    <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 overflow-hidden">
      <!-- Header gradient -->
      <div class="h-28 bg-gradient-to-r from-primary-500 to-primary-600 relative">
        <!-- Pattern overlay untuk tekstur -->
        <div class="absolute inset-0 opacity-10"
          style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 1px); background-size: 24px 24px;">
        </div>
      </div>

      <!-- Konten profil -->
      <div class="px-6 pb-6 -mt-14">
        <div class="flex flex-col sm:flex-row items-start sm:items-end gap-4">
          <!-- Avatar (klik untuk upload) -->
          <div class="relative group cursor-pointer" @click="triggerAvatarUpload">
            <div class="w-24 h-24 rounded-2xl border-4 border-white dark:border-surface-900 overflow-hidden bg-primary-100 dark:bg-primary-500/20 flex items-center justify-center shadow-lg">
              <img
                v-if="avatarPreview || userAvatar"
                :src="avatarPreview || userAvatar"
                alt="Avatar"
                class="w-full h-full object-cover"
              />
              <i v-else class="pi pi-user text-3xl text-primary-500" />
            </div>
            <!-- Overlay saat hover -->
            <div class="absolute inset-0 rounded-2xl bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center border-4 border-transparent">
              <i class="pi pi-camera text-white text-lg" />
            </div>
            <!-- Input file tersembunyi -->
            <input
              ref="avatarInput"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              class="hidden"
              @change="handleAvatarChange"
            />
          </div>

          <!-- Info user -->
          <div class="flex-1 pt-2">
            <h2 class="text-xl font-bold text-surface-800 dark:text-surface-100">
              {{ authStore.userName }}
            </h2>
            <p class="text-sm text-surface-500 dark:text-surface-400">
              {{ authStore.userEmail }}
            </p>
            <div v-if="authStore.family" class="mt-1.5 flex items-center gap-2">
              <span class="inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full"
                :class="roleBadgeClass(authStore.familyRole)">
                <i class="pi pi-shield text-[10px]" />
                {{ roleLabel(authStore.familyRole) }}
              </span>
              <span class="text-xs text-surface-400 dark:text-surface-500">
                di {{ authStore.family.name }}
              </span>
            </div>
          </div>

          <!-- Tombol hapus avatar (jika ada avatar) -->
          <Button
            v-if="userAvatar"
            icon="pi pi-trash"
            severity="danger"
            text
            rounded
            size="small"
            @click="handleDeleteAvatar"
            :loading="avatarDeleting"
            v-tooltip.top="$t('profile.avatar_delete_tooltip')"
          />
        </div>
      </div>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 2: Form Edit Profil                                    -->
    <!-- ============================================================== -->
    <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-6">
      <div class="flex items-center gap-3 mb-6">
        <div class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-500/10 flex items-center justify-center">
          <i class="pi pi-user-edit text-blue-600 dark:text-blue-400" />
        </div>
        <div>
          <h3 class="text-lg font-semibold text-surface-800 dark:text-surface-100">{{ $t('profile.title') }}</h3>
          <p class="text-sm text-surface-500 dark:text-surface-400">{{ $t('profile.subtitle') }}</p>
        </div>
      </div>

      <form @submit.prevent="handleUpdateProfile" class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <!-- Nama -->
        <div class="flex flex-col gap-2">
          <label for="profile-name" class="text-sm font-medium text-surface-700 dark:text-surface-300">{{ $t('profile.name') }}</label>
          <InputText id="profile-name" v-model="profileForm.name" class="w-full" :invalid="!!profileErrors.name" />
          <small v-if="profileErrors.name" class="text-red-500">{{ profileErrors.name }}</small>
        </div>

        <!-- Email -->
        <div class="flex flex-col gap-2">
          <label for="profile-email" class="text-sm font-medium text-surface-700 dark:text-surface-300">{{ $t('profile.email') }}</label>
          <InputText id="profile-email" v-model="profileForm.email" type="email" class="w-full" :invalid="!!profileErrors.email" />
          <small v-if="profileErrors.email" class="text-red-500">{{ profileErrors.email }}</small>
        </div>

        <!-- Timezone -->
        <div class="flex flex-col gap-2">
          <label for="profile-timezone" class="text-sm font-medium text-surface-700 dark:text-surface-300">{{ $t('profile.timezone') }}</label>
          <Select
            id="profile-timezone"
            v-model="profileForm.timezone"
            :options="timezoneOptions"
            option-label="label"
            option-value="value"
            placeholder="Pilih timezone"
            class="w-full"
          />
        </div>

        <!-- Bahasa -->
        <div class="flex flex-col gap-2">
          <label for="profile-locale" class="text-sm font-medium text-surface-700 dark:text-surface-300">{{ $t('profile.language') }}</label>
          <Select
            id="profile-locale"
            v-model="profileForm.locale"
            :options="localeOptions"
            option-label="label"
            option-value="value"
            placeholder="Pilih bahasa"
            class="w-full"
          />
        </div>

        <!-- Tema -->
        <div class="flex flex-col gap-2 sm:col-span-2">
          <label class="text-sm font-medium text-surface-700 dark:text-surface-300">{{ $t('profile.theme') }}</label>
          <div class="flex gap-3">
            <div
              v-for="option in themeOptions"
              :key="option.value"
              @click="profileForm.theme = option.value"
              class="flex-1 flex items-center gap-3 p-3 rounded-xl border-2 cursor-pointer transition-all"
              :class="profileForm.theme === option.value
                ? 'border-primary-500 bg-primary-50 dark:bg-primary-500/10'
                : 'border-surface-200 dark:border-surface-700 hover:border-surface-300 dark:hover:border-surface-600'"
            >
              <i :class="option.icon" class="text-lg" />
              <span class="text-sm font-medium text-surface-700 dark:text-surface-300">{{ option.label }}</span>
            </div>
          </div>
        </div>

        <!-- Tombol simpan -->
        <div class="sm:col-span-2 flex justify-end pt-2">
          <Button
            type="submit"
            :label="$t('profile.save_changes')"
            icon="pi pi-check"
            :loading="profileSaving"
          />
        </div>
      </form>
    </div>

    <!-- ============================================================== -->
    <!-- SECTION 3: Ubah Password                                       -->
    <!-- ============================================================== -->
    <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-6">
      <div class="flex items-center gap-3 mb-6">
        <div class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-500/10 flex items-center justify-center">
          <i class="pi pi-lock text-amber-600 dark:text-amber-400" />
        </div>
        <div>
          <h3 class="text-lg font-semibold text-surface-800 dark:text-surface-100">{{ $t('password.title') }}</h3>
          <p class="text-sm text-surface-500 dark:text-surface-400">{{ $t('password.subtitle') }}</p>
        </div>
      </div>

      <form @submit.prevent="handleChangePassword" class="space-y-5 max-w-md">
        <!-- Password lama -->
        <div class="flex flex-col gap-2">
          <label for="current-password" class="text-sm font-medium text-surface-700 dark:text-surface-300">{{ $t('password.current') }}</label>
          <Password
            id="current-password"
            v-model="passwordForm.current_password"
            :placeholder="$t('password.current_placeholder')"
            class="w-full"
            :feedback="false"
            toggle-mask
            input-class="w-full"
            :invalid="!!passwordErrors.current_password"
          />
          <small v-if="passwordErrors.current_password" class="text-red-500">{{ passwordErrors.current_password }}</small>
        </div>

        <!-- Password baru -->
        <div class="flex flex-col gap-2">
          <label for="new-password" class="text-sm font-medium text-surface-700 dark:text-surface-300">{{ $t('password.new') }}</label>
          <Password
            id="new-password"
            v-model="passwordForm.password"
            :placeholder="$t('password.new_placeholder')"
            class="w-full"
            toggle-mask
            input-class="w-full"
            :invalid="!!passwordErrors.password"
          />
          <small v-if="passwordErrors.password" class="text-red-500">{{ passwordErrors.password }}</small>
        </div>

        <!-- Konfirmasi password baru -->
        <div class="flex flex-col gap-2">
          <label for="confirm-password" class="text-sm font-medium text-surface-700 dark:text-surface-300">{{ $t('password.confirm') }}</label>
          <Password
            id="confirm-password"
            v-model="passwordForm.password_confirmation"
            :placeholder="$t('password.confirm_placeholder')"
            class="w-full"
            :feedback="false"
            toggle-mask
            input-class="w-full"
            :invalid="!!passwordErrors.password_confirmation"
          />
          <small v-if="passwordErrors.password_confirmation" class="text-red-500">{{ passwordErrors.password_confirmation }}</small>
        </div>

        <!-- Tombol ubah password -->
        <div class="pt-2">
          <Button
            type="submit"
            :label="$t('password.change_button')"
            icon="pi pi-lock"
            severity="warn"
            :loading="passwordSaving"
          />
        </div>
      </form>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref, computed, onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '@/stores/auth';
import { profileApi } from '@/api/profile';
import { useToast } from 'primevue/usetoast';
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Button from 'primevue/button';
import Select from 'primevue/select';

const authStore = useAuthStore();
const toast = useToast();
const { t } = useI18n();

// ==================== AVATAR ====================

const avatarInput = ref(null);
const avatarPreview = ref(null);
const avatarDeleting = ref(false);

/** URL avatar user saat ini (dari storage Laravel) */
const userAvatar = computed(() => {
    if (!authStore.user?.avatar) return null;
    return `/storage/${authStore.user.avatar}`;
});

/** Buka dialog pilih file */
function triggerAvatarUpload() {
    avatarInput.value?.click();
}

/**
 * Handle saat user memilih file avatar.
 * Langsung upload ke server tanpa tombol tambahan.
 */
async function handleAvatarChange(event) {
    const file = event.target.files[0];
    if (!file) return;

    // Preview lokal sebelum upload selesai
    avatarPreview.value = URL.createObjectURL(file);

    try {
        await profileApi.uploadAvatar(file);
        await authStore.fetchUser();
        avatarPreview.value = null; // Hapus preview, gunakan URL dari server

        toast.add({
            severity: 'success',
            summary: t('common.success'),
            detail: t('profile.avatar_uploaded'),
            life: 3000,
        });
    } catch (error) {
        avatarPreview.value = null;
        const msg = error.response?.data?.message || t('profile.avatar_upload_failed');
        toast.add({ severity: 'error', summary: t('common.error'), detail: msg, life: 5000 });
    }

    // Reset input agar bisa pilih file yang sama lagi
    event.target.value = '';
}

/** Hapus avatar */
async function handleDeleteAvatar() {
    avatarDeleting.value = true;
    try {
        await profileApi.deleteAvatar();
        await authStore.fetchUser();
        toast.add({
            severity: 'success',
            summary: t('common.success'),
            detail: t('profile.avatar_deleted'),
            life: 3000,
        });
    } catch (error) {
        const msg = error.response?.data?.message || t('profile.avatar_delete_failed');
        toast.add({ severity: 'error', summary: t('common.error'), detail: msg, life: 5000 });
    } finally {
        avatarDeleting.value = false;
    }
}

// ==================== EDIT PROFIL ====================

const profileForm = reactive({
    name: '',
    email: '',
    timezone: 'Asia/Jakarta',
    locale: 'id',
    theme: 'light',
});

const profileErrors = ref({});
const profileSaving = ref(false);

/** Opsi timezone populer Indonesia */
const timezoneOptions = [
    { label: 'WIB — Jakarta (UTC+7)', value: 'Asia/Jakarta' },
    { label: 'WITA — Makassar (UTC+8)', value: 'Asia/Makassar' },
    { label: 'WIT — Jayapura (UTC+9)', value: 'Asia/Jayapura' },
];

const localeOptions = [
    { label: 'Bahasa Indonesia', value: 'id' },
    { label: 'English', value: 'en' },
];

// Theme options dibuat computed agar ikut re-render saat bahasa berganti
const themeOptions = computed(() => [
    { label: t('profile.theme_light'), value: 'light', icon: 'pi pi-sun' },
    { label: t('profile.theme_dark'), value: 'dark', icon: 'pi pi-moon' },
]);

/** Isi form dengan data user saat ini */
function populateProfileForm() {
    const u = authStore.user;
    if (!u) return;
    profileForm.name = u.name || '';
    profileForm.email = u.email || '';
    profileForm.timezone = u.timezone || 'Asia/Jakarta';
    profileForm.locale = u.locale || 'id';
    profileForm.theme = u.theme || 'light';
}

/** Handle submit form edit profil */
async function handleUpdateProfile() {
    profileErrors.value = {};
    profileSaving.value = true;

    try {
        await profileApi.update({ ...profileForm });
        await authStore.fetchUser();
        toast.add({
            severity: 'success',
            summary: t('common.success'),
            detail: t('profile.profile_updated'),
            life: 3000,
        });
    } catch (error) {
        if (error.response?.status === 422) {
            const serverErrors = error.response.data.errors || {};
            profileErrors.value = Object.fromEntries(
                Object.entries(serverErrors).map(([k, v]) => [k, v[0]])
            );
        } else {
            toast.add({
                severity: 'error',
                summary: t('common.error'),
                detail: error.response?.data?.message || t('profile.profile_update_failed'),
                life: 5000,
            });
        }
    } finally {
        profileSaving.value = false;
    }
}

// ==================== UBAH PASSWORD ====================

const passwordForm = reactive({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const passwordErrors = ref({});
const passwordSaving = ref(false);

/** Handle submit form ubah password */
async function handleChangePassword() {
    passwordErrors.value = {};

    // Validasi client-side
    if (!passwordForm.current_password) passwordErrors.value.current_password = t('password.current_required');
    if (!passwordForm.password) passwordErrors.value.password = t('password.new_required');
    else if (passwordForm.password.length < 8) passwordErrors.value.password = t('password.min_length');
    if (passwordForm.password !== passwordForm.password_confirmation) {
        passwordErrors.value.password_confirmation = t('password.confirmation_mismatch');
    }

    if (Object.keys(passwordErrors.value).length > 0) return;

    passwordSaving.value = true;
    try {
        await profileApi.changePassword({ ...passwordForm });

        // Reset form setelah berhasil
        passwordForm.current_password = '';
        passwordForm.password = '';
        passwordForm.password_confirmation = '';

        toast.add({
            severity: 'success',
            summary: t('common.success'),
            detail: t('password.changed'),
            life: 3000,
        });
    } catch (error) {
        if (error.response?.status === 422) {
            const serverErrors = error.response.data.errors || {};
            passwordErrors.value = Object.fromEntries(
                Object.entries(serverErrors).map(([k, v]) => [k, v[0]])
            );
        } else {
            toast.add({
                severity: 'error',
                summary: t('common.error'),
                detail: error.response?.data?.message || t('password.change_failed'),
                life: 5000,
            });
        }
    } finally {
        passwordSaving.value = false;
    }
}

// ==================== HELPER ====================

/** Class CSS untuk badge role */
function roleBadgeClass(role) {
    const map = {
        admin: 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400',
        member: 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400',
        viewer: 'bg-surface-100 text-surface-600 dark:bg-surface-700 dark:text-surface-400',
    };
    return map[role] || map.viewer;
}

/** Label role mengikuti bahasa aktif (dari file i18n) */
function roleLabel(role) {
    const key = `role.${role}`;
    return t(key) !== key ? t(key) : role;
}

// ==================== LIFECYCLE ====================

onMounted(() => {
    populateProfileForm();
});
</script>
