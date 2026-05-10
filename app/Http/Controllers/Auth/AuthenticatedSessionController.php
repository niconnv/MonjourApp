<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * ==========================================================================
 * AuthenticatedSessionController - Controller untuk Login & Logout
 * ==========================================================================
 *
 * Controller ini menangani proses login (membuat session) dan logout (menghapus session).
 * "Session" adalah cara Laravel mengingat bahwa user sudah login.
 *
 * KONSEP SESSION:
 * - Saat login berhasil, Laravel membuat "session" di server
 * - Session ID disimpan di cookie browser user
 * - Setiap request berikutnya, Laravel cek cookie ini untuk tahu siapa user-nya
 * - Saat logout, session dihapus = user tidak dikenali lagi
 *
 * ALUR LOGIN:
 * 1. User buka /login → tampilkan form (create)
 * 2. User submit email & password → proses autentikasi (store)
 * 3. Jika berhasil → buat session → redirect ke dashboard
 * 4. Jika gagal → tampilkan error
 *
 * ALUR LOGOUT:
 * 1. User klik tombol logout (POST /logout)
 * 2. Session dihapus
 * 3. CSRF token di-regenerate (keamanan)
 * 4. Redirect ke halaman utama
 */
class AuthenticatedSessionController extends Controller
{
    /**
     * Tampilkan halaman form login.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Proses login (autentikasi user).
     *
     * BEST PRACTICE:
     * - Validasi dan autentikasi dipisah ke LoginRequest (Form Request)
     *   Ini adalah contoh "Single Responsibility Principle" - setiap class punya 1 tanggung jawab
     * - Session di-regenerate setelah login untuk mencegah "Session Fixation Attack"
     *   (serangan dimana hacker mencuri session ID sebelum user login)
     *
     * @param LoginRequest $request - Form Request khusus login (lihat LoginRequest.php)
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        // STEP 1: Autentikasi user (cek email + password)
        // Method authenticate() ada di LoginRequest - termasuk rate limiting
        $request->authenticate();

        // STEP 2: Regenerate session ID
        // WAJIB dilakukan setelah login berhasil!
        // Ini mencegah "Session Fixation Attack" dimana:
        // - Hacker bisa set session ID ke browser korban sebelum login
        // - Setelah korban login, hacker pakai session ID yang sama
        // - Dengan regenerate(), session ID lama tidak berlaku lagi
        $request->session()->regenerate();

        // STEP 3: Redirect ke halaman yang dituju sebelum login
        // intended() = jika user mencoba akses /dashboard tapi belum login,
        // setelah login akan di-redirect ke /dashboard (bukan ke halaman default)
        // Ini memberikan UX yang baik
        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Proses logout (hapus session).
     *
     * BEST PRACTICE KEAMANAN:
     * - Gunakan guard('web') secara eksplisit (jelas guard mana yang di-logout)
     * - invalidate() = hapus SEMUA data session (bukan cuma auth)
     * - regenerateToken() = buat CSRF token baru (mencegah CSRF attack setelah logout)
     */
    public function destroy(Request $request): RedirectResponse
    {
        // STEP 1: Logout dari guard 'web'
        // Guard adalah "penjaga" yang menentukan cara autentikasi
        // 'web' = guard default untuk aplikasi web (menggunakan session + cookie)
        Auth::guard('web')->logout();

        // STEP 2: Hapus semua data session
        // Ini memastikan tidak ada data sensitif yang tersisa setelah logout
        $request->session()->invalidate();

        // STEP 3: Regenerate CSRF token
        // CSRF token lama tidak boleh digunakan lagi setelah logout
        // Ini mencegah serangan CSRF (Cross-Site Request Forgery)
        $request->session()->regenerateToken();

        // STEP 4: Redirect ke halaman utama
        return redirect('/');
    }
}
