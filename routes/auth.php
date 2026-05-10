<?php

/**
 * ==========================================================================
 * AUTH ROUTES - Rute Autentikasi Laravel
 * ==========================================================================
 *
 * File ini berisi semua rute (URL) yang berhubungan dengan autentikasi.
 * Laravel menggunakan konsep "route" untuk menghubungkan URL dengan Controller.
 *
 * KONSEP PENTING:
 * - Route::get()  = Menampilkan halaman (HTTP GET)
 * - Route::post() = Mengirim/memproses data (HTTP POST)
 * - Route::put()  = Mengupdate data (HTTP PUT)
 *
 * MIDDLEWARE:
 * - 'guest'    = Hanya bisa diakses jika BELUM login (redirect ke dashboard jika sudah login)
 * - 'auth'     = Hanya bisa diakses jika SUDAH login (redirect ke login jika belum)
 * - 'signed'   = URL harus memiliki signature valid (mencegah manipulasi URL)
 * - 'throttle' = Membatasi jumlah request (mencegah spam/brute force)
 */

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute untuk TAMU (belum login)
|--------------------------------------------------------------------------
| Middleware 'guest' memastikan user yang sudah login tidak bisa
| mengakses halaman register/login lagi. Mereka akan di-redirect
| ke dashboard secara otomatis.
*/
Route::middleware('guest')->group(function () {

    // --- REGISTRASI ---
    // GET  /register = Tampilkan form registrasi
    // POST /register = Proses data registrasi (simpan user baru)
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store']);

    // --- LOGIN ---
    // GET  /login = Tampilkan form login
    // POST /login = Proses autentikasi (cek email & password)
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    // --- LUPA PASSWORD ---
    // GET  /forgot-password = Tampilkan form input email untuk reset
    // POST /forgot-password = Kirim link reset password ke email user
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    // --- RESET PASSWORD ---
    // GET  /reset-password/{token} = Tampilkan form password baru (dari link email)
    // POST /reset-password         = Simpan password baru
    // {token} adalah token unik yang dikirim ke email user sebagai bukti kepemilikan
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

/*
|--------------------------------------------------------------------------
| Rute untuk USER YANG SUDAH LOGIN
|--------------------------------------------------------------------------
| Middleware 'auth' memastikan hanya user yang sudah login
| yang bisa mengakses rute-rute di bawah ini.
*/
Route::middleware('auth')->group(function () {

    // --- VERIFIKASI EMAIL ---
    // Menampilkan halaman "silakan verifikasi email Anda"
    // __invoke = Controller hanya punya 1 method (Single Action Controller)
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    // Memproses klik link verifikasi dari email
    // 'signed'       = Memastikan URL tidak dimanipulasi (keamanan)
    // 'throttle:6,1' = Maksimal 6 request per 1 menit (anti spam)
    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    // Kirim ulang email verifikasi
    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    // --- KONFIRMASI PASSWORD ---
    // Digunakan sebelum aksi sensitif (hapus akun, ubah email, dll)
    // Ini seperti "masukkan password lagi untuk konfirmasi"
    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    // --- UPDATE PASSWORD ---
    // PUT /password = Ubah password dari halaman profil
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    // --- LOGOUT ---
    // POST /logout = Keluar dari aplikasi
    // Menggunakan POST (bukan GET) agar tidak bisa di-logout lewat link biasa (CSRF protection)
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});
