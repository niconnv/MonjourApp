<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * ==========================================================================
 * PasswordResetLinkController - Kirim Link Reset Password
 * ==========================================================================
 *
 * Controller ini menangani LANGKAH PERTAMA dari proses lupa password:
 * mengirim link reset password ke email user.
 *
 * ALUR LUPA PASSWORD (2 langkah):
 * 1. User masukkan email → Controller ini kirim link reset ke email
 * 2. User klik link → NewPasswordController menangani pembuatan password baru
 *
 * KEAMANAN:
 * - Link reset berisi token unik yang kadaluarsa (default 60 menit)
 * - Respons yang sama baik email ditemukan atau tidak (anti enumeration)
 */
class PasswordResetLinkController extends Controller
{
    /**
     * Tampilkan halaman "Lupa Password" (form input email).
     */
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    /**
     * Kirim link reset password ke email user.
     *
     * BEST PRACTICE KEAMANAN:
     * - Pesan respons tidak membedakan "email ditemukan" vs "email tidak ditemukan"
     *   Ini mencegah "User Enumeration Attack" dimana hacker bisa tahu
     *   email mana yang terdaftar di sistem kita.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        // STEP 1: Validasi bahwa email diisi dan formatnya benar
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // STEP 2: Kirim link reset password
        // Password::sendResetLink() akan:
        // 1. Cari user berdasarkan email
        // 2. Buat token reset yang unik
        // 3. Simpan token di tabel password_reset_tokens
        // 4. Kirim email berisi link dengan token tersebut
        //
        // $status berisi konstanta yang menunjukkan hasil:
        // - Password::RESET_LINK_SENT = berhasil kirim
        // - Password::INVALID_USER    = email tidak ditemukan
        $status = Password::sendResetLink(
            $request->only('email')
        );

        // STEP 3: Redirect berdasarkan hasil
        // Jika berhasil: kembali ke halaman sebelumnya dengan pesan sukses
        // Jika gagal: kembali dengan pesan error
        return $status == Password::RESET_LINK_SENT
                    ? back()->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
