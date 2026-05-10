<!--
  ==========================================================================
  LoginView — Halaman Login
  ==========================================================================

  Form login dengan email dan password.
  Menggunakan PrimeVue InputText dan Button.
  Terhubung ke API /api/v1/auth/login via auth store.

  FLOW:
  1. User isi email & password
  2. Klik "Masuk" → authStore.login() dipanggil
  3. Jika berhasil → redirect ke /dashboard (handled di store)
  4. Jika gagal → tampilkan pesan error via Toast
-->

<template>
  <div>
    <!-- Judul form -->
    <h2 class="text-2xl font-bold text-surface-800 dark:text-surface-100 mb-6 text-center">
      Masuk ke Akun
    </h2>

    <!-- Form login -->
    <form @submit.prevent="handleLogin" class="space-y-5">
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
          placeholder="Masukkan password"
          class="w-full"
          :feedback="false"
          toggle-mask
          input-class="w-full"
          :invalid="!!errors.password"
        />
        <small v-if="errors.password" class="text-red-500">{{ errors.password }}</small>
      </div>

      <!-- Tombol login -->
      <Button
        type="submit"
        label="Masuk"
        icon="pi pi-sign-in"
        class="w-full"
        :loading="authStore.loading"
      />
    </form>

    <!-- Link ke register -->
    <p class="mt-6 text-center text-sm text-surface-500 dark:text-surface-400">
      Belum punya akun?
      <router-link
        to="/register"
        class="text-primary-600 dark:text-primary-400 hover:underline font-medium"
      >
        Daftar di sini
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

// Data form (reactive agar semua field reactive sekaligus)
const form = reactive({
    email: '',
    password: '',
});

// Error validasi per-field
const errors = ref({});

/**
 * Handle submit form login.
 * Validasi sederhana di client, lalu kirim ke server via auth store.
 */
async function handleLogin() {
    // Reset errors
    errors.value = {};

    // Validasi client-side sederhana
    if (!form.email) errors.value.email = 'Email wajib diisi';
    if (!form.password) errors.value.password = 'Password wajib diisi';

    // Jika ada error, jangan lanjut
    if (Object.keys(errors.value).length > 0) return;

    try {
        await authStore.login({
            email: form.email,
            password: form.password,
        });

        toast.add({
            severity: 'success',
            summary: 'Berhasil',
            detail: 'Selamat datang kembali!',
            life: 3000,
        });
    } catch (error) {
        const response = error.response;

        if (response?.status === 422) {
            // Validation error dari Laravel — tampilkan per-field
            const serverErrors = response.data.errors || {};
            errors.value = {
                email: serverErrors.email?.[0],
                password: serverErrors.password?.[0],
            };
        } else if (response?.status === 401) {
            // Email atau password salah
            toast.add({
                severity: 'error',
                summary: 'Login Gagal',
                detail: response.data.message || 'Email atau password salah',
                life: 5000,
            });
        } else {
            // Error lainnya (server error, network error)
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
