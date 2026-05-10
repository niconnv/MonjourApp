<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * ==========================================================================
 * EmailVerificationNotificationController - Kirim Ulang Email Verifikasi
 * ==========================================================================
 *
 * Controller ini menangani permintaan "kirim ulang email verifikasi".
 * Digunakan ketika user tidak menerima email verifikasi pertama
 * (masuk spam, salah email, dll).
 *
 * BEST PRACTICE:
 * - Cek dulu apakah email sudah terverifikasi (hindari kirim email sia-sia)
 * - Rute ini dilindungi middleware 'throttle:6,1' untuk mencegah spam
 *   (maksimal 6 request per menit)
 */
class EmailVerificationNotificationController extends Controller
{
    /**
     * Kirim ulang email verifikasi.
     */
    public function store(Request $request): RedirectResponse
    {
        // Jika email sudah diverifikasi, tidak perlu kirim lagi
        // Langsung redirect ke dashboard
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        // Kirim email verifikasi
        // sendEmailVerificationNotification() adalah method bawaan dari trait
        // MustVerifyEmail yang ada di model User.
        // Method ini akan mengirim email berisi link verifikasi ke alamat email user
        $request->user()->sendEmailVerificationNotification();

        // Kembali ke halaman sebelumnya dengan pesan sukses
        // Pesan 'verification-link-sent' bisa ditangkap di view
        return back()->with('status', 'verification-link-sent');
    }
}
