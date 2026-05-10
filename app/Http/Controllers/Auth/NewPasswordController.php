<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * ==========================================================================
 * NewPasswordController - Buat Password Baru (dari Link Reset)
 * ==========================================================================
 *
 * Controller ini menangani LANGKAH KEDUA dari proses lupa password:
 * membuat password baru setelah user klik link dari email.
 *
 * ALUR:
 * 1. User klik link reset di email: /reset-password/{token}?email=xxx
 * 2. Tampilkan form input password baru (create)
 * 3. User submit password baru (store)
 * 4. Validasi token + update password di database
 * 5. Redirect ke halaman login
 *
 * KEAMANAN:
 * - Token hanya berlaku sekali (single use)
 * - Token kadaluarsa setelah 60 menit (config/auth.php)
 * - remember_token di-regenerate untuk invalidate session lama
 */
class NewPasswordController extends Controller
{
    /**
     * Tampilkan form reset password.
     *
     * Token dikirim sebagai parameter URL: /reset-password/{token}
     * Email dikirim sebagai query string: ?email=user@example.com
     */
    public function create(Request $request): View
    {
        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Proses pembuatan password baru.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // STEP 1: Validasi input
        // - token: token dari URL (hidden input di form)
        // - email: email user
        // - password: password baru (harus dikonfirmasi dan memenuhi aturan)
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // STEP 2: Reset password
        // Password::reset() akan:
        // 1. Cari user berdasarkan email
        // 2. Validasi token (cocok dan belum kadaluarsa)
        // 3. Jika valid, jalankan callback untuk update password
        // 4. Hapus token dari database (single use)
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                // Update password dan remember_token
                // forceFill() digunakan karena 'remember_token' mungkin tidak ada di $fillable
                // (ini adalah pengecualian yang aman karena kita kontrol datanya)
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    // Generate remember_token baru untuk invalidate semua session lama
                    // Ini memastikan jika hacker punya session lama, session itu tidak berlaku lagi
                    'remember_token' => Str::random(60),
                ])->save();

                // Trigger event PasswordReset
                // Bisa digunakan untuk: kirim notifikasi, log aktivitas, dll
                event(new PasswordReset($user));
            }
        );

        // STEP 3: Redirect berdasarkan hasil
        // Berhasil: redirect ke login dengan pesan sukses
        // Gagal: kembali ke form dengan pesan error (token invalid/expired)
        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
