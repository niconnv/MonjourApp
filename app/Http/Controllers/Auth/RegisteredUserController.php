<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * ==========================================================================
 * RegisteredUserController - Controller untuk Registrasi User Baru
 * ==========================================================================
 *
 * Controller ini menangani proses pendaftaran user baru.
 * Mengikuti pola REST: create() untuk tampilkan form, store() untuk simpan data.
 *
 * ALUR REGISTRASI:
 * 1. User buka /register (method create)
 * 2. User isi form dan submit (method store)
 * 3. Data divalidasi
 * 4. User baru dibuat di database
 * 5. Event Registered di-trigger (bisa untuk kirim email welcome, dll)
 * 6. User langsung di-login-kan
 * 7. Redirect ke dashboard
 */
class RegisteredUserController extends Controller
{
    /**
     * Tampilkan halaman form registrasi.
     *
     * Method ini dipanggil saat user mengakses GET /register.
     * Return type View memastikan method ini selalu mengembalikan halaman.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Proses data registrasi dari form.
     *
     * Method ini dipanggil saat user submit form registrasi (POST /register).
     *
     * BEST PRACTICE yang diterapkan:
     * - Validasi input sebelum menyimpan ke database
     * - Password di-hash (JANGAN pernah simpan password plain text!)
     * - Gunakan Event untuk logic tambahan (loose coupling)
     * - Auto-login setelah registrasi (UX yang baik)
     *
     * @throws ValidationException Jika validasi gagal
     */
    public function store(Request $request): RedirectResponse
    {
        // STEP 1: Validasi input dari form
        // - 'required'          = Field wajib diisi
        // - 'string'            = Harus berupa teks
        // - 'lowercase'         = Email di-lowercase-kan (konsistensi)
        // - 'email'             = Harus format email valid
        // - 'max:255'           = Maksimal 255 karakter (sesuai kolom database)
        // - 'unique:User'       = Email tidak boleh sudah terdaftar
        // - 'confirmed'         = Harus ada field password_confirmation yang cocok
        // - Password::defaults()= Aturan password dari AppServiceProvider (min 8 karakter, dll)
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // STEP 2: Buat user baru di database
        // Hash::make() mengenkripsi password menggunakan bcrypt (one-way hashing)
        // Artinya password tidak bisa di-decrypt kembali - ini adalah BEST PRACTICE keamanan
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        // STEP 3: Trigger event Registered
        // Event ini akan menjalankan listener yang terdaftar, misalnya:
        // - Kirim email verifikasi (SendEmailVerificationNotification)
        // - Kirim email welcome
        // - Catat di log
        // Menggunakan event = kode lebih modular dan mudah di-extend
        event(new Registered($user));

        // STEP 4: Auto-login user yang baru mendaftar
        // Setelah registrasi berhasil, user langsung masuk tanpa harus login manual
        Auth::login($user);

        // STEP 5: Redirect ke halaman dashboard
        // absolute: false = menggunakan relative URL (lebih portable)
        return redirect(route('dashboard', absolute: false));
    }
}
