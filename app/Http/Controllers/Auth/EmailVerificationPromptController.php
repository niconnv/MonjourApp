<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ==========================================================================
 * EmailVerificationPromptController - Halaman "Verifikasi Email Anda"
 * ==========================================================================
 *
 * Controller ini menampilkan halaman yang meminta user untuk memverifikasi email.
 * Jika email sudah diverifikasi, langsung redirect ke dashboard.
 *
 * KONSEP SINGLE ACTION CONTROLLER:
 * Controller ini hanya punya 1 method: __invoke()
 * Ini adalah best practice ketika controller hanya melakukan 1 hal.
 * Di route, cukup tulis: Route::get('verify-email', EmailVerificationPromptController::class)
 * (tidak perlu menyebut method-nya)
 *
 * CARA MENGAKTIFKAN VERIFIKASI EMAIL:
 * 1. Model User harus implement MustVerifyEmail:
 *    class User extends Authenticatable implements MustVerifyEmail
 * 2. Tambahkan middleware 'verified' pada rute yang membutuhkan email terverifikasi
 */
class EmailVerificationPromptController extends Controller
{
    /**
     * Tampilkan halaman verifikasi email, atau redirect jika sudah terverifikasi.
     *
     * __invoke() = method yang dipanggil secara otomatis ketika class dipanggil
     * seperti function. Ini adalah fitur PHP yang disebut "Invokable Class".
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        // Cek apakah user sudah verifikasi email
        // hasVerifiedEmail() mengecek kolom email_verified_at di tabel users
        // Jika kolom ini terisi (bukan null), artinya email sudah diverifikasi
        return $request->user()->hasVerifiedEmail()
                    ? redirect()->intended(route('dashboard', absolute: false))
                    : view('auth.verify-email');
    }
}
