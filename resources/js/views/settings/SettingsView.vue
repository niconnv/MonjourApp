<!--
  ==========================================================================
  SettingsView — Halaman Pengaturan (Fase 9)
  ==========================================================================

  Halaman pengaturan user:
  1. Profil — Nama, email, avatar
  2. Tampilan — Dark/Light mode
  3. Regional — Timezone, bahasa
  4. Keamanan — Ganti password

  Backend: ProfileController (sudah ada)
-->

<template>
  <div class="space-y-6 max-w-3xl">

    <!-- Header -->
    <div>
      <h1 class="text-2xl font-bold text-surface-800 dark:text-surface-100">
        <i class="pi pi-cog mr-2" />Pengaturan
      </h1>
      <p class="mt-1 text-surface-500 dark:text-surface-400">
        Kelola profil dan preferensi akun Anda.
      </p>
    </div>

    <!-- ============================================================ -->
    <!-- 1. PROFIL                                                    -->
    <!-- ============================================================ -->
    <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-6">
      <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200 mb-5 flex items-center gap-2">
        <i class="pi pi-user text-xs" /> Profil
      </h3>

      <div class="flex flex-col sm:flex-row gap-6">
        <!-- Avatar -->
        <div class="flex flex-col items-center gap-3">
          <div class="w-20 h-20 rounded-2xl overflow-hidden border-2 border-surface-200 dark:border-surface-700 flex items-center justify-center bg-surface-100 dark:bg-surface-800">
            <img v-if="avatarUrl" :src="avatarUrl" alt="Avatar" class="w-full h-full object-cover" />
            <i v-else class="pi pi-user text-3xl text-surface-400" />
          </div>
          <div class="flex gap-2">
            <label class="cursor-pointer text-xs text-teal-600 dark:text-teal-400 hover:underline font-medium">
              Upload
              <input type="file" class="hidden" accept="image/jpeg,image/png,image/webp" @change="uploadAvatar" />
            </label>
            <button v-if="avatarUrl" @click="deleteAvatar" class="text-xs text-rose-500 hover:underline font-medium">
              Hapus
            </button>
          </div>
        </div>

        <!-- Name & Email -->
        <div class="flex-1 space-y-4">
          <div>
            <label class="block text-xs font-semibold text-surface-600 dark:text-surface-400 mb-1.5">Nama</label>
            <InputText
              v-model="profileForm.name"
              class="w-full"
              placeholder="Nama lengkap"
            />
          </div>
          <div>
            <label class="block text-xs font-semibold text-surface-600 dark:text-surface-400 mb-1.5">Email</label>
            <InputText
              v-model="profileForm.email"
              class="w-full"
              placeholder="Email"
              type="email"
            />
          </div>
          <div class="flex justify-end">
            <Button
              label="Simpan Profil"
              icon="pi pi-check"
              size="small"
              @click="saveProfile"
              :loading="savingProfile"
            />
          </div>
        </div>
      </div>
    </div>

    <!-- ============================================================ -->
    <!-- 2. TAMPILAN                                                  -->
    <!-- ============================================================ -->
    <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-6">
      <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200 mb-5 flex items-center gap-2">
        <i class="pi pi-palette text-xs" /> Tampilan
      </h3>

      <div class="flex items-center justify-between">
        <div>
          <p class="text-sm font-medium text-surface-800 dark:text-surface-100">Mode Gelap</p>
          <p class="text-xs text-surface-400 mt-0.5">Atur tampilan menjadi gelap atau terang.</p>
        </div>
        <div class="flex items-center gap-3">
          <span class="text-xs text-surface-500">{{ isDark ? '🌙 Gelap' : '☀️ Terang' }}</span>
          <ToggleSwitch v-model="darkModeToggle" @change="onToggleDarkMode" />
        </div>
      </div>
    </div>

    <!-- ============================================================ -->
    <!-- 3. REGIONAL                                                  -->
    <!-- ============================================================ -->
    <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-6">
      <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200 mb-5 flex items-center gap-2">
        <i class="pi pi-globe text-xs" /> Regional
      </h3>

      <div class="space-y-4">
        <!-- Timezone -->
        <div>
          <label class="block text-xs font-semibold text-surface-600 dark:text-surface-400 mb-1.5">Zona Waktu</label>
          <Select
            v-model="regionalForm.timezone"
            :options="timezoneOptions"
            optionLabel="label"
            optionValue="value"
            placeholder="Pilih timezone"
            class="w-full"
            filter
          />
        </div>

        <!-- Bahasa -->
        <div>
          <label class="block text-xs font-semibold text-surface-600 dark:text-surface-400 mb-1.5">Bahasa</label>
          <Select
            v-model="regionalForm.locale"
            :options="localeOptions"
            optionLabel="label"
            optionValue="value"
            placeholder="Pilih bahasa"
            class="w-full"
          />
        </div>

        <div class="flex justify-end">
          <Button
            label="Simpan Regional"
            icon="pi pi-check"
            size="small"
            @click="saveRegional"
            :loading="savingRegional"
          />
        </div>
      </div>
    </div>

    <!-- ============================================================ -->
    <!-- 4. KEAMANAN — Ganti Password                                 -->
    <!-- ============================================================ -->
    <div class="bg-white dark:bg-surface-900 rounded-2xl border border-surface-200 dark:border-surface-700 p-6">
      <h3 class="text-sm font-semibold text-surface-700 dark:text-surface-200 mb-5 flex items-center gap-2">
        <i class="pi pi-lock text-xs" /> Keamanan
      </h3>

      <div class="space-y-4 max-w-md">
        <div>
          <label class="block text-xs font-semibold text-surface-600 dark:text-surface-400 mb-1.5">Password Lama</label>
          <Password
            v-model="passwordForm.current_password"
            :feedback="false"
            toggle-mask
            class="w-full"
            input-class="w-full"
            placeholder="Masukkan password lama"
          />
        </div>
        <div>
          <label class="block text-xs font-semibold text-surface-600 dark:text-surface-400 mb-1.5">Password Baru</label>
          <Password
            v-model="passwordForm.password"
            toggle-mask
            class="w-full"
            input-class="w-full"
            placeholder="Minimal 8 karakter"
          />
        </div>
        <div>
          <label class="block text-xs font-semibold text-surface-600 dark:text-surface-400 mb-1.5">Konfirmasi Password Baru</label>
          <Password
            v-model="passwordForm.password_confirmation"
            :feedback="false"
            toggle-mask
            class="w-full"
            input-class="w-full"
            placeholder="Ulangi password baru"
          />
        </div>
        <div class="flex justify-end">
          <Button
            label="Ubah Password"
            icon="pi pi-lock"
            size="small"
            severity="warning"
            @click="changePassword"
            :loading="changingPassword"
          />
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue';
import { useToast } from 'primevue/usetoast';

import Button from 'primevue/button';
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Select from 'primevue/select';
import ToggleSwitch from 'primevue/toggleswitch';

import { useAuthStore } from '@/stores/auth';
import { useTheme } from '@/composables/useTheme';
import { profileApi } from '@/api/profile';

const toast = useToast();
const authStore = useAuthStore();
const { isDark, toggleDark } = useTheme();

// ==================== STATE ====================

const savingProfile = ref(false);
const savingRegional = ref(false);
const changingPassword = ref(false);

// Profile form
const profileForm = reactive({
    name: '',
    email: '',
});

// Regional form
const regionalForm = reactive({
    timezone: 'Asia/Jakarta',
    locale: 'id',
});

// Password form
const passwordForm = reactive({
    current_password: '',
    password: '',
    password_confirmation: '',
});

// Dark mode toggle (synced with theme store)
const darkModeToggle = ref(false);

// Avatar URL
const avatarUrl = computed(() => {
    if (!authStore.user?.avatar) return null;
    return `/storage/${authStore.user.avatar}`;
});

// ==================== OPTIONS ====================

const timezoneOptions = [
    { label: 'WIB — Jakarta (GMT+7)', value: 'Asia/Jakarta' },
    { label: 'WITA — Makassar (GMT+8)', value: 'Asia/Makassar' },
    { label: 'WIT — Jayapura (GMT+9)', value: 'Asia/Jayapura' },
    { label: 'Singapore (GMT+8)', value: 'Asia/Singapore' },
    { label: 'Tokyo (GMT+9)', value: 'Asia/Tokyo' },
    { label: 'London (GMT+0)', value: 'Europe/London' },
    { label: 'New York (GMT-5)', value: 'America/New_York' },
];

const localeOptions = [
    { label: '🇮🇩 Bahasa Indonesia', value: 'id' },
    { label: '🇺🇸 English', value: 'en' },
];

// ==================== LIFECYCLE ====================

onMounted(() => {
    loadUserData();
});

function loadUserData() {
    const user = authStore.user;
    if (user) {
        profileForm.name = user.name || '';
        profileForm.email = user.email || '';
        regionalForm.timezone = user.timezone || 'Asia/Jakarta';
        regionalForm.locale = user.locale || 'id';
        darkModeToggle.value = isDark.value;
    }
}

// ==================== METHODS ====================

/** Simpan profil (nama + email) */
async function saveProfile() {
    savingProfile.value = true;
    try {
        const { data } = await profileApi.update({
            name: profileForm.name,
            email: profileForm.email,
        });

        // Update auth store
        authStore.user = data.data;
        localStorage.setItem('auth_user', JSON.stringify(data.data));

        toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Profil berhasil diperbarui.', life: 3000 });
    } catch (error) {
        const msg = error.response?.data?.message || 'Gagal menyimpan profil.';
        toast.add({ severity: 'error', summary: 'Gagal', detail: msg, life: 3000 });
    } finally {
        savingProfile.value = false;
    }
}

/** Toggle dark/light mode + simpan ke server */
async function onToggleDarkMode() {
    toggleDark();
    try {
        const theme = isDark.value ? 'dark' : 'light';
        await profileApi.update({ theme });
    } catch {
        // Silent — theme sudah berubah di local, gagal sync ke server tidak masalah
    }
}

/** Simpan regional settings */
async function saveRegional() {
    savingRegional.value = true;
    try {
        const { data } = await profileApi.update({
            timezone: regionalForm.timezone,
            locale: regionalForm.locale,
        });

        authStore.user = data.data;
        localStorage.setItem('auth_user', JSON.stringify(data.data));

        toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Pengaturan regional berhasil disimpan.', life: 3000 });
    } catch (error) {
        const msg = error.response?.data?.message || 'Gagal menyimpan pengaturan.';
        toast.add({ severity: 'error', summary: 'Gagal', detail: msg, life: 3000 });
    } finally {
        savingRegional.value = false;
    }
}

/** Upload avatar */
async function uploadAvatar(event) {
    const file = event.target.files[0];
    if (!file) return;

    try {
        const formData = new FormData();
        formData.append('avatar', file);

        const { data } = await profileApi.uploadAvatar(formData);

        // Update auth store avatar
        if (authStore.user) {
            authStore.user.avatar = data.data.avatar;
            localStorage.setItem('auth_user', JSON.stringify(authStore.user));
        }

        toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Avatar berhasil diupload.', life: 3000 });
    } catch (error) {
        const msg = error.response?.data?.message || 'Gagal upload avatar.';
        toast.add({ severity: 'error', summary: 'Gagal', detail: msg, life: 3000 });
    }
}

/** Hapus avatar */
async function deleteAvatar() {
    try {
        await profileApi.deleteAvatar();

        if (authStore.user) {
            authStore.user.avatar = null;
            localStorage.setItem('auth_user', JSON.stringify(authStore.user));
        }

        toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Avatar berhasil dihapus.', life: 3000 });
    } catch {
        toast.add({ severity: 'error', summary: 'Gagal', detail: 'Gagal menghapus avatar.', life: 3000 });
    }
}

/** Ganti password */
async function changePassword() {
    if (passwordForm.password !== passwordForm.password_confirmation) {
        toast.add({ severity: 'warn', summary: 'Peringatan', detail: 'Password baru dan konfirmasi tidak cocok.', life: 3000 });
        return;
    }

    changingPassword.value = true;
    try {
        await profileApi.changePassword({
            current_password: passwordForm.current_password,
            password: passwordForm.password,
            password_confirmation: passwordForm.password_confirmation,
        });

        // Reset form
        passwordForm.current_password = '';
        passwordForm.password = '';
        passwordForm.password_confirmation = '';

        toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Password berhasil diubah.', life: 3000 });
    } catch (error) {
        const msg = error.response?.data?.message || 'Gagal mengubah password.';
        toast.add({ severity: 'error', summary: 'Gagal', detail: msg, life: 3000 });
    } finally {
        changingPassword.value = false;
    }
}
</script>
