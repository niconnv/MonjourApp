<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

/**
 * ==========================================================================
 * ProfileController - Kelola Profil User
 * ==========================================================================
 *
 * Controller ini menangani 3 aksi terkait profil user:
 * - edit()    = Tampilkan halaman edit profil
 * - update()  = Update data profil (nama, email)
 * - destroy() = Hapus akun user
 *
 * BEST PRACTICE:
 * - Menggunakan Form Request (ProfileUpdateRequest) untuk validasi
 * - Menggunakan isDirty() untuk cek perubahan sebelum melakukan aksi
 * - Meminta password sebelum hapus akun (aksi destruktif)
 */
class ProfileController extends Controller
{
    /**
     * Tampilkan halaman edit profil.
     *
     * $request->user() mengembalikan model User yang sedang login.
     * Data user dikirim ke view agar bisa ditampilkan di form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update data profil user.
     *
     * BEST PRACTICE:
     * - Validasi dipisah ke ProfileUpdateRequest (Form Request)
     * - Hanya field yang lolos validasi yang di-fill ($request->validated())
     * - Jika email berubah, status verifikasi di-reset (harus verifikasi ulang)
     *
     * @param ProfileUpdateRequest $request - Form Request dengan validasi nama & email
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        // fill() mengisi atribut model dengan data yang sudah tervalidasi
        // Hanya mengisi, BELUM menyimpan ke database
        $request->user()->fill($request->validated());

        // isDirty('email') mengecek apakah email BERUBAH dari nilai aslinya
        // Jika email berubah, reset verifikasi email (set email_verified_at = null)
        // Ini adalah BEST PRACTICE keamanan: email baru harus diverifikasi ulang
        // Alasan: memastikan user benar-benar pemilik email baru tersebut
        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        // Simpan perubahan ke database
        $request->user()->save();

        // Redirect kembali ke halaman profil dengan pesan sukses
        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Hapus akun user.
     *
     * BEST PRACTICE KEAMANAN:
     * - Minta password untuk konfirmasi (aksi tidak bisa di-undo!)
     * - Logout DULU baru hapus (urutan penting!)
     * - Bersihkan session dan CSRF token setelah logout
     * - Gunakan error bag 'userDeletion' agar error tidak tercampur dengan form lain
     */
    public function destroy(Request $request): RedirectResponse
    {
        // Validasi: user harus memasukkan password yang benar
        // 'current_password' = rule bawaan Laravel untuk cek password saat ini
        // Error bag 'userDeletion' = memisahkan error dari form lain di halaman yang sama
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        // Simpan referensi user sebelum logout
        // (setelah logout, $request->user() akan return null)
        $user = $request->user();

        // URUTAN INI PENTING:
        // 1. Logout dulu (hapus relasi auth dari session)
        Auth::logout();

        // 2. Baru hapus user dari database
        $user->delete();

        // 3. Bersihkan session dan CSRF token
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // 4. Redirect ke halaman utama
        return Redirect::to('/');
    }
}
