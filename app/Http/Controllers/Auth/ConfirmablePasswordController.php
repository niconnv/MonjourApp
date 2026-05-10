<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * ==========================================================================
 * ConfirmablePasswordController - Konfirmasi Password Sebelum Aksi Sensitif
 * ==========================================================================
 *
 * Controller ini digunakan untuk meminta user memasukkan password lagi
 * sebelum melakukan aksi sensitif seperti:
 * - Menghapus akun
 * - Mengubah email
 * - Mengakses pengaturan keamanan
 *
 * KONSEP:
 * Mirip seperti saat kamu mau transfer uang di mobile banking,
 * diminta masukkan PIN lagi meskipun sudah login.
 *
 * BEST PRACTICE:
 * - Konfirmasi password berlaku selama waktu tertentu (default 3 jam)
 * - Setelah lewat, user harus konfirmasi lagi
 * - Ini melindungi dari serangan jika seseorang mengakses device yang ditinggalkan
 *
 * CARA PAKAI:
 * Tambahkan middleware 'password.confirm' pada rute yang ingin dilindungi:
 * Route::get('/settings', ...)->middleware('password.confirm');
 */
class ConfirmablePasswordController extends Controller
{
    /**
     * Tampilkan halaman konfirmasi password.
     */
    public function show(): View
    {
        return view('auth.confirm-password');
    }

    /**
     * Proses konfirmasi password.
     *
     * Validasi apakah password yang dimasukkan cocok dengan akun yang login.
     */
    public function store(Request $request): RedirectResponse
    {
        // Cek apakah password yang dimasukkan cocok dengan user yang sedang login
        // Auth::guard('web')->validate() hanya MENGECEK, tidak melakukan login ulang
        // Ini berbeda dengan Auth::attempt() yang membuat session baru
        if (! Auth::guard('web')->validate([
            'email' => $request->user()->email,
            'password' => $request->password,
        ])) {
            throw ValidationException::withMessages([
                'password' => __('auth.password'),
            ]);
        }

        // Simpan waktu konfirmasi di session
        // Laravel akan mengecek waktu ini saat user mengakses rute dengan
        // middleware 'password.confirm'. Jika sudah lewat batas waktu
        // (default 3 jam, bisa diubah di config/auth.php 'password_timeout'),
        // user akan diminta konfirmasi lagi
        $request->session()->put('auth.password_confirmed_at', time());

        // Redirect ke halaman yang dituju sebelum diminta konfirmasi
        return redirect()->intended(route('dashboard', absolute: false));
    }
}
