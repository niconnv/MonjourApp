<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * ==========================================================================
 * LoginRequest - Form Request untuk Validasi & Autentikasi Login
 * ==========================================================================
 *
 * Form Request adalah cara Laravel memisahkan logika validasi dari Controller.
 * Ini adalah BEST PRACTICE karena:
 * 1. Controller tetap bersih dan fokus pada alur (thin controller)
 * 2. Validasi bisa di-reuse di tempat lain
 * 3. Mudah di-test secara terpisah
 *
 * FITUR KEAMANAN di class ini:
 * - Rate Limiting: Membatasi percobaan login (anti brute-force attack)
 * - Throttle Key: Berdasarkan email + IP address (spesifik per user per device)
 *
 * APA ITU BRUTE FORCE ATTACK?
 * Serangan dimana hacker mencoba ribuan kombinasi password secara otomatis.
 * Dengan rate limiting, setelah 5 percobaan gagal, user harus menunggu
 * sebelum bisa mencoba lagi.
 */
class LoginRequest extends FormRequest
{
    /**
     * Apakah user diizinkan membuat request ini?
     *
     * Return true = siapa saja boleh mencoba login.
     * Jika return false, akan muncul error 403 Forbidden.
     *
     * Kapan return false? Misalnya jika ada fitur "ban IP address"
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi untuk form login.
     *
     * Ini dijalankan SEBELUM method authenticate().
     * Jika validasi gagal, user di-redirect kembali ke form dengan pesan error.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Email wajib diisi, harus string, dan format email valid
            'email' => ['required', 'string', 'email'],

            // Password wajib diisi dan harus string
            // Catatan: di sini tidak perlu validasi kompleks seperti di registrasi
            // karena kita hanya perlu mencocokkan dengan database
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Proses autentikasi (cek email + password ke database).
     *
     * Method ini dipanggil dari AuthenticatedSessionController@store.
     * Menggabungkan rate limiting + autentikasi dalam satu flow.
     *
     * @throws ValidationException Jika login gagal atau terkena rate limit
     */
    public function authenticate(): void
    {
        // STEP 1: Cek apakah sudah terlalu banyak percobaan gagal
        $this->ensureIsNotRateLimited();

        // STEP 2: Coba autentikasi dengan email dan password
        // Auth::attempt() akan:
        // - Cari user berdasarkan email di database
        // - Bandingkan password yang diinput dengan hash di database
        // - Jika cocok, return true dan set user ke session
        //
        // $this->only('email', 'password') = ambil hanya field email & password dari request
        // $this->boolean('remember')       = apakah checkbox "remember me" dicentang?
        //   Jika true, session akan bertahan lebih lama (biasanya 2 minggu)
        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            // Login gagal: tambah counter percobaan gagal
            RateLimiter::hit($this->throttleKey());

            // Lempar error validasi dengan pesan "These credentials do not match our records"
            // Pesan sengaja tidak spesifik (tidak bilang "email salah" atau "password salah")
            // Ini adalah BEST PRACTICE keamanan agar hacker tidak tahu field mana yang salah
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        // Login berhasil: reset counter percobaan gagal
        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Cek apakah user sudah melebihi batas percobaan login.
     *
     * BEST PRACTICE: Rate limiting mencegah brute-force attack.
     * Setelah 5 percobaan gagal, user harus menunggu sebelum bisa mencoba lagi.
     *
     * @throws ValidationException Jika sudah melebihi batas
     */
    public function ensureIsNotRateLimited(): void
    {
        // Cek apakah sudah lebih dari 5 percobaan gagal
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return; // Belum melebihi batas, lanjutkan
        }

        // Trigger event Lockout (bisa digunakan untuk logging atau notifikasi)
        event(new Lockout($this));

        // Hitung berapa detik lagi user bisa mencoba
        $seconds = RateLimiter::availableIn($this->throttleKey());

        // Tampilkan pesan error: "Too many login attempts. Please try again in X seconds."
        throw ValidationException::withMessages([
            'email' => trans('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Buat "throttle key" unik untuk rate limiting.
     *
     * Key dibuat dari: email (lowercase) + IP address
     * Contoh: "john@example.com|192.168.1.1"
     *
     * Mengapa pakai email + IP?
     * - Hanya email: satu hacker bisa block login user lain (DoS attack)
     * - Hanya IP: hacker bisa coba banyak email dari satu IP
     * - Email + IP: lebih seimbang dan aman
     *
     * Str::transliterate() mengubah karakter khusus (ñ, ü, dll) ke ASCII
     * agar key konsisten
     */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')).'|'.$this->ip());
    }
}
