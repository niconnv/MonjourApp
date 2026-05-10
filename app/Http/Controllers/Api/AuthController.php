<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;

/**
 * ==========================================================================
 * API AuthController - Autentikasi JWT untuk Multi-Platform
 * ==========================================================================
 *
 * Controller ini menangani autentikasi via API menggunakan JWT (JSON Web Token).
 * Bisa digunakan oleh berbagai platform:
 * - Mobile App (Android/iOS)
 * - SPA Frontend (React, Vue, Angular)
 * - Desktop App (Electron, dll)
 * - Third-party integration
 *
 * APA ITU JWT?
 * JWT adalah token berupa string panjang yang berisi informasi user.
 * Struktur JWT: HEADER.PAYLOAD.SIGNATURE
 *
 * Contoh: eyJhbGciOiJIUzI1NiJ9.eyJzdWIiOjF9.rN5Kx4jKqz7M
 *         |---- header ----|  |-- payload --|  |-- signature --|
 *
 * - HEADER    = Algoritma enkripsi yang digunakan (HS256)
 * - PAYLOAD   = Data user (id, email, waktu kadaluarsa, dll)
 * - SIGNATURE = Tanda tangan digital (dibuat dari header + payload + secret key)
 *
 * KENAPA JWT UNTUK MULTI-PLATFORM?
 * 1. Stateless: Server tidak perlu simpan session (ringan & scalable)
 * 2. Cross-domain: Token bisa dipakai di domain berbeda
 * 3. Self-contained: Token sudah berisi info user (tidak perlu query DB setiap request)
 * 4. Universal: Semua platform bisa mengirim HTTP header
 *
 * ALUR JWT:
 * 1. Client kirim email + password ke /api/auth/login
 * 2. Server validasi → jika cocok, buat JWT token → kirim ke client
 * 3. Client simpan token (localStorage, SharedPreferences, Keychain, dll)
 * 4. Setiap request berikutnya, client kirim token di header:
 *    Authorization: Bearer <token>
 * 5. Server validasi token → jika valid, proses request
 * 6. Jika token kadaluarsa, client harus refresh atau login ulang
 *
 * BEST PRACTICE KEAMANAN JWT:
 * - Set waktu kadaluarsa pendek (60 menit) untuk access token
 * - Gunakan refresh token untuk mendapatkan access token baru
 * - Simpan token di tempat aman (bukan localStorage untuk web, gunakan httpOnly cookie)
 * - Selalu gunakan HTTPS di production
 * - Jangan simpan data sensitif di payload JWT
 *
 * TENTANG SCRAMBLE (Auto API Documentation):
 * Scramble membaca PHPDoc dan code kamu untuk generate dokumentasi otomatis.
 * - @tags = mengelompokkan endpoint di sidebar dokumentasi
 * - @unauthenticated = menandai endpoint yang tidak butuh token
 * - Validasi $request->validate([...]) otomatis jadi "Request Body" di docs
 * - Return response()->json([...]) otomatis jadi "Response" di docs
 * Kamu TIDAK perlu tulis annotation Swagger/@OA sama sekali!
 *
 * @tags Auth
 */
class AuthController extends Controller
{
    /**
     * Register - Daftar akun baru.
     *
     * Membuat akun user baru, otomatis membuat keluarga baru,
     * dan menjadikan user sebagai admin keluarga tersebut.
     * Langsung mendapatkan JWT token untuk akses API.
     *
     * ALUR REGISTER:
     * 1. Validasi input (nama, email, password, nama keluarga opsional)
     * 2. Buat user baru
     * 3. Buat family baru dengan invite code acak 6 karakter
     * 4. Assign user sebagai admin family
     * 5. Buat JWT token
     * 6. Return token + info family
     *
     * Semua langkah dibungkus dalam DB::transaction() agar jika salah satu
     * gagal, semua perubahan di-rollback (tidak ada data setengah jadi).
     *
     * @unauthenticated
     */
    public function register(Request $request): JsonResponse
    {
        // STEP 1: Validasi input
        // family_name opsional — jika tidak diisi, pakai "Keluarga {nama user}"
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'family_name' => ['nullable', 'string', 'max:255'],
        ]);

        // STEP 2: Bungkus semua operasi dalam transaction
        // Jika salah satu query gagal, semua di-rollback (aman, tidak ada data korup)
        $result = DB::transaction(function () use ($request) {

            // 2a. Buat user baru
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            // 2b. Buat family baru
            // Nama family default: "Keluarga {Nama User}" jika tidak diisi
            // Invite code: 6 karakter acak huruf besar + angka (contoh: "AB12CD")
            $family = Family::create([
                'name' => $request->family_name ?: "Keluarga {$user->name}",
                'invite_code' => $this->generateInviteCode(),
                'created_by' => $user->id,
            ]);

            // 2c. Assign user sebagai admin keluarga
            // Admin = hak akses penuh (CRUD wallet, budget, invite member, dll)
            $family->members()->create([
                'user_id' => $user->id,
                'role' => 'admin',
                'joined_at' => now(),
            ]);

            return $user;
        });

        // STEP 3: Buat JWT token
        $token = auth('api')->login($result);

        // STEP 4: Return response dengan token
        return response()->json([
            'status' => 'success',
            'message' => __('Registration successful.'),
            'data' => [
                'access_token' => $token,
                'token_type' => 'bearer',
                'expires_in' => auth('api')->factory()->getTTL() * 60,
            ],
        ], 201);
    }

    /**
     * Generate kode invite 6 karakter unik.
     *
     * Kode terdiri dari huruf besar dan angka (tanpa karakter ambigu: 0/O, 1/I/L).
     * Contoh: "AB2CDE", "X7K9M3"
     * Loop sampai menemukan kode yang belum dipakai keluarga lain.
     */
    private function generateInviteCode(): string
    {
        // Karakter yang digunakan (tanpa 0, O, 1, I, L agar tidak ambigu)
        $characters = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $characters[random_int(0, strlen($characters) - 1)];
            }
        } while (Family::where('invite_code', $code)->exists());

        return $code;
    }

    /**
     * Login - Dapatkan JWT token.
     *
     * Autentikasi dengan email dan password untuk mendapatkan JWT token.
     * Token ini harus disimpan oleh client dan dikirim di header
     * `Authorization: Bearer <token>` pada setiap request ke endpoint yang dilindungi.
     *
     * @unauthenticated
     */
    public function login(Request $request): JsonResponse
    {
        // STEP 1: Validasi input
        $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        // STEP 2: Ambil credentials (email + password)
        $credentials = $request->only('email', 'password');

        // STEP 3: Coba autentikasi dan buat token
        // auth('api')->attempt() akan:
        // 1. Cari user berdasarkan email
        // 2. Cocokkan password dengan hash di database
        // 3. Jika cocok, buat JWT token dan return token tersebut
        // 4. Jika tidak cocok, return false
        $token = auth('api')->attempt($credentials);

        if (!$token) {
            // Login gagal: return error 401 (Unauthorized)
            // Pesan sengaja generik (tidak spesifik email/password salah)
            // Ini adalah BEST PRACTICE keamanan (anti enumeration)
            return response()->json([
                'status' => 'error',
                'message' => __('Invalid credentials.'),
            ], 401);
        }

        // Login berhasil: return token
        return response()->json([
            'status' => 'success',
            'message' => __('Login successful.'),
            'data' => [
                'access_token' => $token,
                'token_type' => 'bearer',
                'expires_in' => auth('api')->factory()->getTTL() * 60,
            ],
        ]);
    }

    /**
     * Logout - Invalidate JWT token.
     *
     * Menghapus (blacklist) JWT token yang sedang digunakan.
     * Setelah logout, token yang sama tidak bisa dipakai lagi.
     * Client harus menghapus token dari penyimpanan lokal.
     */
    public function logout(): JsonResponse
    {
        // Invalidate (blacklist) token yang sedang digunakan
        // Token ini tidak akan diterima lagi oleh server
        auth('api')->logout();

        return response()->json([
            'status' => 'success',
            'message' => __('Successfully logged out.'),
        ]);
    }

    /**
     * Refresh - Perpanjang JWT token.
     *
     * Membuat token baru dari token lama yang hampir/sudah kadaluarsa.
     * Token lama otomatis di-blacklist setelah refresh berhasil.
     *
     * **Alur di client:**
     * 1. Request gagal dengan 401 (token expired)
     * 2. Kirim token lama ke endpoint ini
     * 3. Simpan token baru yang dikembalikan
     * 4. Ulangi request yang gagal dengan token baru
     */
    public function refresh(): JsonResponse
    {
        // refresh() = buat token baru dari token lama
        // Token lama otomatis di-blacklist
        $token = auth('api')->refresh();

        return response()->json([
            'status' => 'success',
            'message' => __('Token refreshed.'),
            'data' => [
                'access_token' => $token,
                'token_type' => 'bearer',
                'expires_in' => auth('api')->factory()->getTTL() * 60,
            ],
        ]);
    }

    /**
     * Me - Data user yang sedang login.
     *
     * Mengembalikan data profil user beserta info keluarga dan role-nya.
     * Berguna untuk menampilkan profil di app atau memvalidasi token.
     *
     * Response menyertakan:
     * - Data user (nama, email, avatar, timezone, dll)
     * - Data family (nama keluarga, invite code)
     * - Role user di keluarga (admin/member/viewer)
     */
    public function me(): JsonResponse
    {
        // Ambil user beserta relasi family member → family
        // Eager loading dengan 'familyMember.family' agar tidak N+1 query
        $user = auth('api')->user();
        $user->load('familyMember.family');

        // Susun response dengan info family terpisah agar rapi
        $userData = $user->toArray();
        $familyMember = $user->familyMember;

        // Tambahkan info family ke response (terpisah dari user data)
        $userData['family'] = $familyMember ? [
            'id' => $familyMember->family->id,
            'name' => $familyMember->family->name,
            'invite_code' => $familyMember->family->invite_code,
            'role' => $familyMember->role,
        ] : null;

        // Hapus field familyMember mentah (sudah diformat di atas)
        unset($userData['family_member']);

        return response()->json([
            'status' => 'success',
            'data' => $userData,
        ]);
    }
}
