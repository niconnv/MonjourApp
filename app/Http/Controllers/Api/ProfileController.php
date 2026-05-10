<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChangePasswordRequest;
use App\Http\Requests\Api\UpdateProfileRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * ==========================================================================
 * ProfileController — Kelola Profil User
 * ==========================================================================
 *
 * Controller untuk mengelola profil user yang sedang login:
 * - Update data profil (nama, email, timezone, locale, theme)
 * - Upload foto avatar
 * - Hapus foto avatar
 * - Ubah password
 *
 * Semua endpoint membutuhkan JWT token (middleware auth:api).
 *
 * TENTANG AVATAR:
 * - Disimpan di storage/app/public/avatars/{user_id}.{ext}
 * - Bisa diakses via URL: /storage/avatars/{user_id}.jpg
 * - Pastikan sudah jalankan: php artisan storage:link
 * - Format yang didukung: JPG, PNG, WEBP (max 2MB)
 *
 * @tags Profile
 */
class ProfileController extends Controller
{
    /**
     * Update profil user.
     *
     * Update data profil user yang sedang login.
     * Semua field opsional — kirim hanya field yang ingin diubah.
     * Field yang bisa diupdate: name, email, timezone, locale, theme.
     */
    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();

        // Update hanya field yang dikirim (validated = sudah lolos validasi)
        $user->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => __('Profile updated successfully.'),
            'data' => $user->fresh(), // fresh() = ambil ulang dari DB agar data terbaru
        ]);
    }

    /**
     * Upload avatar.
     *
     * Upload foto profil user. File lama otomatis dihapus dan diganti.
     * Format: JPG, PNG, atau WEBP. Maksimal 2MB.
     */
    public function uploadAvatar(Request $request): JsonResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.required' => 'File avatar wajib dikirim.',
            'avatar.image' => 'File harus berupa gambar.',
            'avatar.mimes' => 'Format yang didukung: JPG, PNG, WEBP.',
            'avatar.max' => 'Ukuran file maksimal 2MB.',
        ]);

        $user = $request->user();

        // Hapus avatar lama jika ada
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        // Simpan avatar baru ke storage/app/public/avatars/
        // Nama file menggunakan user ID agar unik dan mudah dicari
        $path = $request->file('avatar')->store('avatars', 'public');

        // Update path avatar di database
        $user->update(['avatar' => $path]);

        return response()->json([
            'status' => 'success',
            'message' => __('Avatar uploaded successfully.'),
            'data' => [
                'avatar' => $path,
                'avatar_url' => Storage::disk('public')->url($path),
            ],
        ]);
    }

    /**
     * Hapus avatar.
     *
     * Menghapus foto profil user. Setelah dihapus, avatar kembali ke default.
     */
    public function deleteAvatar(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->avatar) {
            return response()->json([
                'status' => 'error',
                'message' => __("You don't have an avatar yet."),
            ], 404);
        }

        // Hapus file dari storage
        Storage::disk('public')->delete($user->avatar);

        // Set avatar ke null di database
        $user->update(['avatar' => null]);

        return response()->json([
            'status' => 'success',
            'message' => __('Avatar deleted successfully.'),
        ]);
    }

    /**
     * Ubah password.
     *
     * Mengubah password user. Harus mengirimkan password lama
     * sebagai konfirmasi keamanan, beserta password baru dan konfirmasinya.
     */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();

        // Update password (casting 'hashed' di model otomatis meng-hash)
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => __('Password changed successfully.'),
        ]);
    }
}
