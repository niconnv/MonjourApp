<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;

/**
 * ==========================================================================
 * VerifyEmailController - Proses Klik Link Verifikasi Email
 * ==========================================================================
 *
 * Controller ini memproses saat user klik link verifikasi dari email.
 * Link tersebut memiliki format: /verify-email/{id}/{hash}
 *
 * KEAMANAN:
 * - {id}   = ID user (untuk identifikasi)
 * - {hash} = hash dari email user (untuk validasi)
 * - URL juga ditandatangani (signed URL) sehingga tidak bisa dimanipulasi
 *
 * EmailVerificationRequest (bawaan Laravel) otomatis memvalidasi:
 * 1. User yang login = user yang ada di link (id cocok)
 * 2. Hash email cocok
 * 3. Signature URL valid
 *
 * Ini adalah Single Action Controller (hanya punya __invoke)
 */
class VerifyEmailController extends Controller
{
    /**
     * Tandai email user sebagai terverifikasi.
     *
     * @param EmailVerificationRequest $request - Request khusus yang otomatis
     *        memvalidasi id, hash, dan signature URL
     */
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        // Jika email sudah pernah diverifikasi sebelumnya, langsung redirect
        // Ini mencegah event Verified di-trigger berulang kali
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
        }

        // Tandai email sebagai terverifikasi
        // markEmailAsVerified() akan mengisi kolom email_verified_at dengan waktu sekarang
        // Method ini return true jika berhasil (email belum pernah diverifikasi sebelumnya)
        if ($request->user()->markEmailAsVerified()) {
            // Trigger event Verified
            // Event ini bisa digunakan untuk:
            // - Kirim email welcome
            // - Aktifkan fitur tertentu
            // - Catat di log
            event(new Verified($request->user()));
        }

        // Redirect ke dashboard dengan query ?verified=1
        // Query ini bisa digunakan di frontend untuk menampilkan notifikasi
        // "Email berhasil diverifikasi!"
        return redirect()->intended(route('dashboard', absolute: false).'?verified=1');
    }
}
