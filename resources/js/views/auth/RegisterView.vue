<!--
  ==========================================================================
  RegisterView — Halaman Daftar Akun Baru
  ==========================================================================

  Form registrasi dengan nama, email, password, dan konfirmasi password.
  Menggunakan PrimeVue InputText, Password, dan Button.
  Terhubung ke API /api/v1/auth/register via auth store.

  FLOW:
  1. User isi semua field
  2. Klik "Daftar" → authStore.register() dipanggil
  3. Jika berhasil → otomatis login dan redirect ke /dashboard
  4. Jika gagal → tampilkan pesan error (validasi atau server error)
-->

<template>
  <div>
    <!-- Judul form -->
    <h2 class="text-2xl font-bold text-surface-800 dark:text-surface-100 mb-6 text-center">
      Buat Akun Baru
    </h2>

    <!-- Form register -->
    <form @submit.prevent="handleRegister" class="space-y-5">
      <!-- Nama -->
      <div class="flex flex-col gap-2">
        <label for="name" class="text-sm font-medium text-surface-700 dark:text-surface-300">
          Nama Lengkap
        </label>
        <InputText
          id="name"
          v-model="form.name"
          placeholder="Masukkan nama lengkap"
          class="w-full"
          :invalid="!!errors.name"
        />
        <small v-if="errors.name" class="text-red-500">{{ errors.name }}</small>
      </div>

      <!-- Email -->
      <div class="flex flex-col gap-2">
        <label for="email" class="text-sm font-medium text-surface-700 dark:text-surface-300">
          Email
        </label>
        <InputText
          id="email"
          v-model="form.email"
          type="email"
          placeholder="nama@email.com"
          class="w-full"
          :invalid="!!errors.email"
        />
        <small v-if="errors.email" class="text-red-500">{{ errors.email }}</small>
      </div>

      <!-- Password -->
      <div class="flex flex-col gap-2">
        <label for="password" class="text-sm font-medium text-surface-700 dark:text-surface-300">
          Password
        </label>
        <Password
          id="password"
          v-model="form.password"
          placeholder="Minimal 8 karakter"
          class="w-full"
          toggle-mask
          input-class="w-full"
          :invalid="!!errors.password"
        >
          <!-- Panduan kekuatan password bawaan PrimeVue -->
          <template #header>
            <h6 class="font-semibold text-sm mb-2">Kekuatan Password</h6>
          </template>
          <template #footer>
            <ul class="mt-2 ml-2 text-xs text-surface-500 list-disc space-y-1">
              <li>Minimal 8 karakter</li>
              <li>Gunakan huruf besar dan kecil</li>
              <li>Gunakan angka dan simbol</li>
            </ul>
          </template>
        </Password>
        <small v-if="errors.password" class="text-red-500">{{ errors.password }}</small>
      </div>

      <!-- Konfirmasi Password -->
      <div class="flex flex-col gap-2">
        <label for="password_confirmation" class="text-sm font-medium text-surface-700 dark:text-surface-300">
          Konfirmasi Password
        </label>
        <Password
          id="password_confirmation"
          v-model="form.password_confirmation"
          placeholder="Ulangi password"
          class="w-full"
          :feedback="false"
          toggle-mask
          input-class="w-full"
          :invalid="!!errors.password_confirmation"
        />
        <small v-if="errors.password_confirmation" class="text-red-500">
          {{ errors.password_confirmation }}
        </small>
      </div>

      <!-- Tombol register -->
      <Button
        type="submit"
        label="Daftar"
        icon="pi pi-user-plus"
        class="w-full"
        :loading="authStore.loading"
      />
    </form>

    <!-- Link ke login -->
    <p class="mt-6 text-center text-sm text-surface-500 dark:text-surface-400">
      Sudah punya akun?
      <router-link
        to="/login"
        class="text-primary-600 dark:text-primary-400 hover:underline font-medium"
      >
        Masuk di sini
      </router-link>
    </p>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useAuthStore } from '@/stores/auth';
import { useToast } from 'primevue/usetoast';
import InputText from 'primevue/inputtext';
import Password from 'primevue/password';
import Button from 'primevue/button';

const authStore = useAuthStore();
const toast = useToast();

// Data form
const form = reactive({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

// Error validasi per-field
const errors = ref({});

/**
 * Handle submit form register.
 * Validasi client-side, lalu kirim ke server via auth store.
 */
async function handleRegister() {
    // Reset errors
    errors.value = {};

    // Validasi client-side
    if (!form.name) errors.value.name = 'Nama wajib diisi';
    if (!form.email) errors.value.email = 'Email wajib diisi';
    if (!form.password) errors.value.password = 'Password wajib diisi';
    else if (form.password.length < 8) errors.value.password = 'Password minimal 8 karakter';
    if (form.password !== form.password_confirmation) {
        errors.value.password_confirmation = 'Konfirmasi password tidak cocok';
    }

    // Jika ada error, jangan lanjut
    if (Object.keys(errors.value).length > 0) return;

    try {
        await authStore.register({
            name: form.name,
            email: form.email,
            password: form.password,
            password_confirmation: form.password_confirmation,
        });

        toast.add({
            severity: 'success',
            summary: 'Berhasil',
            detail: 'Akun berhasil dibuat! Selamat datang di MonjourApp.',
            life: 3000,
        });
    } catch (error) {
        const response = error.response;

        if (response?.status === 422) {
            // Validation error dari Laravel
            const serverErrors = response.data.errors || {};
            errors.value = {
                name: serverErrors.name?.[0],
                email: serverErrors.email?.[0],
                password: serverErrors.password?.[0],
                password_confirmation: serverErrors.password_confirmation?.[0],
            };
        } else {
            toast.add({
                severity: 'error',
                summary: 'Terjadi Kesalahan',
                detail: 'Tidak dapat terhubung ke server. Coba lagi nanti.',
                life: 5000,
            });
        }
    }
}
</script>
