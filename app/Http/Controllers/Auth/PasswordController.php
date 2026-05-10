<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * ==========================================================================
 * PasswordController - Update Password dari Halaman Profil
 * ==========================================================================
 *
 * Controller ini menangani perubahan password saat user sudah login.
 * Berbeda dengan NewPasswordController yang untuk "lupa password",
 * controller ini untuk user yang TAHU password lamanya dan ingin menggantinya.
 *
 * BEST PRACTICE:
 * - Selalu minta password lama sebelum mengubah ke yang baru (verifikasi identitas)
 * - Gunakan 'current_password' rule bawaan Laravel (otomatis cek ke database)
 * - Gunakan validateWithBag() untuk menghindari konflik pesan error di halaman profil
 */
class PasswordController extends Controller
{
    /**
     * Update password user.
     *
     * Dipanggil dari halaman profil (PUT /password).
     */
    public function update(Request $request): RedirectResponse
    {
        // Validasi input
        // validateWithBag('updatePassword') = menempatkan error di "bag" khusus
        // Ini berguna karena halaman profil punya beberapa form sekaligus
        // (update profil, update password, hapus akun)
        // Dengan error bag, kita bisa tampilkan error di form yang tepat
        //
        // 'current_password' = rule bawaan Laravel yang otomatis cek apakah
        //                      password yang dimasukkan cocok dengan password di database
        // Password::defaults() = aturan minimum password (dikonfigurasi di AppServiceProvider)
        // 'confirmed' = harus ada field password_confirmation yang nilainya sama
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        // Update password user yang sedang login
        // $request->user() = mendapatkan model User yang sedang login
        // Hash::make() = mengenkripsi password baru sebelum disimpan
        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        // Redirect kembali dengan pesan sukses
        // Pesan 'password-updated' bisa ditangkap di view untuk menampilkan notifikasi
        return back()->with('status', 'password-updated');
    }
}
