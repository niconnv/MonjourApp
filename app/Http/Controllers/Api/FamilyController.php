<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\JoinFamilyRequest;
use App\Http\Requests\Api\UpdateFamilyRequest;
use App\Models\Family;
use App\Models\FamilyMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * ==========================================================================
 * FamilyController — Kelola Keluarga
 * ==========================================================================
 *
 * Controller untuk manajemen keluarga:
 * - Lihat detail keluarga + daftar anggota
 * - Update nama keluarga (Admin)
 * - Regenerate kode invite (Admin)
 * - Join keluarga via kode invite
 * - Ubah role anggota (Admin)
 * - Keluarkan anggota (Admin)
 * - Keluar dari keluarga (Member/Viewer)
 *
 * KONSEP FAMILY:
 * Setiap user hanya bisa menjadi anggota SATU keluarga.
 * Saat register, otomatis dibuat keluarga baru dan user jadi admin.
 * User lain bisa join menggunakan invite code 6 karakter.
 *
 * @tags Family
 */
class FamilyController extends Controller
{
    /**
     * Detail keluarga beserta daftar anggota.
     *
     * Menampilkan informasi keluarga user yang sedang login
     * beserta semua anggotanya (nama, email, role, tanggal join).
     */
    public function show(Request $request): JsonResponse
    {
        $familyMember = $request->user()->familyMember;
        $family = $familyMember->family;

        // Eager load semua anggota beserta data user-nya
        $family->load(['members.user']);

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $family->id,
                'name' => $family->name,
                'invite_code' => $family->invite_code,
                'created_at' => $family->created_at,
                'members' => $family->members->map(function ($member) {
                    return [
                        'id' => $member->id,
                        'user_id' => $member->user_id,
                        'name' => $member->user->name,
                        'email' => $member->user->email,
                        'avatar' => $member->user->avatar,
                        'role' => $member->role,
                        'joined_at' => $member->joined_at,
                    ];
                }),
            ],
        ]);
    }

    /**
     * Update nama keluarga.
     *
     * Hanya admin yang boleh mengubah nama keluarga.
     * Middleware family-role:admin sudah memastikan role user.
     */
    public function update(UpdateFamilyRequest $request): JsonResponse
    {
        $family = $request->user()->familyMember->family;

        $family->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => 'Nama keluarga berhasil diperbarui.',
            'data' => [
                'id' => $family->id,
                'name' => $family->name,
            ],
        ]);
    }

    /**
     * Regenerate kode invite.
     *
     * Membuat kode invite baru 6 karakter. Kode lama tidak berlaku lagi.
     * Berguna jika kode lama sudah tersebar dan admin ingin membatasinya.
     * Hanya admin yang boleh melakukan ini.
     */
    public function regenerateCode(Request $request): JsonResponse
    {
        $family = $request->user()->familyMember->family;

        // Generate kode baru yang unik
        $family->update([
            'invite_code' => $this->generateInviteCode(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Kode invite baru berhasil dibuat. Kode lama sudah tidak berlaku.',
            'data' => [
                'invite_code' => $family->invite_code,
            ],
        ]);
    }

    /**
     * Buat keluarga baru.
     *
     * User yang belum punya keluarga bisa membuat keluarga baru.
     * User otomatis menjadi admin (kepala keluarga) dari keluarga baru.
     * Kode invite 6 karakter otomatis di-generate.
     *
     * POST /api/v1/family/create
     * Body: { name }
     */
    public function create(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama keluarga wajib diisi.',
            'name.max' => 'Nama keluarga maksimal 255 karakter.',
        ]);

        $user = $request->user();

        // Cek apakah user sudah punya keluarga
        if ($user->familyMember) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamu sudah bergabung dengan keluarga. Keluar dulu dari keluarga saat ini.',
            ], 422);
        }

        // Buat keluarga baru + daftarkan user sebagai admin (dalam satu transaksi)
        $family = DB::transaction(function () use ($request, $user) {
            $family = Family::create([
                'name' => $request->name,
                'invite_code' => $this->generateInviteCode(),
                'created_by' => $user->id,
            ]);

            $family->members()->create([
                'user_id' => $user->id,
                'role' => 'admin', // Pembuat otomatis jadi kepala keluarga
                'joined_at' => now(),
            ]);

            return $family;
        });

        return response()->json([
            'status' => 'success',
            'message' => "Keluarga \"{$family->name}\" berhasil dibuat. Kamu menjadi kepala keluarga.",
            'data' => [
                'family_id' => $family->id,
                'family_name' => $family->name,
                'invite_code' => $family->invite_code,
                'role' => 'admin',
            ],
        ], 201);
    }

    /**
     * Join keluarga via kode invite.
     *
     * User yang belum punya keluarga bisa join menggunakan kode invite.
     * User otomatis mendapat role 'member' saat join.
     *
     * VALIDASI:
     * - User belum boleh punya keluarga (hanya bisa di 1 keluarga)
     * - Kode invite harus valid (ada di database)
     */
    public function join(JoinFamilyRequest $request): JsonResponse
    {
        $user = $request->user();

        // Cek apakah user sudah punya keluarga
        if ($user->familyMember) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamu sudah bergabung dengan keluarga. Keluar dulu dari keluarga saat ini untuk join keluarga lain.',
            ], 422);
        }

        // Cari keluarga berdasarkan invite code (case insensitive)
        $family = Family::where('invite_code', strtoupper($request->invite_code))->first();

        if (!$family) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode invite tidak valid atau sudah tidak berlaku.',
            ], 404);
        }

        // Daftarkan user sebagai member keluarga
        $family->members()->create([
            'user_id' => $user->id,
            'role' => 'member', // User baru selalu jadi member, bisa diubah admin nanti
            'joined_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Berhasil bergabung dengan keluarga \"{$family->name}\".",
            'data' => [
                'family_id' => $family->id,
                'family_name' => $family->name,
                'role' => 'member',
            ],
        ]);
    }

    /**
     * Ubah role anggota keluarga.
     *
     * Admin bisa mengubah role anggota lain (member ↔ viewer).
     * Admin tidak bisa mengubah role dirinya sendiri.
     * Harus selalu ada minimal 1 admin di keluarga.
     *
     * @param string $memberId — ID record di tabel family_members
     */
    public function updateRole(Request $request, string $memberId): JsonResponse
    {
        $request->validate([
            'role' => ['required', 'string', 'in:admin,member,viewer'],
        ], [
            'role.required' => 'Role wajib diisi.',
            'role.in' => 'Role harus admin, member, atau viewer.',
        ]);

        $currentUser = $request->user();
        $currentMember = $currentUser->familyMember;

        // Cari anggota yang akan diubah role-nya
        $targetMember = FamilyMember::where('id', $memberId)
            ->where('family_id', $currentMember->family_id)
            ->first();

        if (!$targetMember) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anggota tidak ditemukan.',
            ], 404);
        }

        // Tidak boleh ubah role diri sendiri
        if ($targetMember->user_id === $currentUser->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak bisa mengubah role diri sendiri.',
            ], 422);
        }

        // Jika mengubah admin menjadi role lain, cek masih ada admin tersisa
        if ($targetMember->role === 'admin' && $request->role !== 'admin') {
            $adminCount = FamilyMember::where('family_id', $currentMember->family_id)
                ->where('role', 'admin')
                ->count();

            if ($adminCount <= 1) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tidak bisa mengubah role. Keluarga harus memiliki minimal 1 admin.',
                ], 422);
            }
        }

        $targetMember->update(['role' => $request->role]);

        return response()->json([
            'status' => 'success',
            'message' => 'Role anggota berhasil diubah.',
            'data' => [
                'member_id' => $targetMember->id,
                'user_name' => $targetMember->user->name,
                'new_role' => $targetMember->role,
            ],
        ]);
    }

    /**
     * Keluarkan anggota dari keluarga.
     *
     * Admin bisa mengeluarkan anggota (member/viewer).
     * Admin tidak bisa mengeluarkan dirinya sendiri (gunakan leave).
     * Admin tidak bisa mengeluarkan admin lain.
     *
     * @param string $memberId — ID record di tabel family_members
     */
    public function removeMember(Request $request, string $memberId): JsonResponse
    {
        $currentUser = $request->user();
        $currentMember = $currentUser->familyMember;

        $targetMember = FamilyMember::where('id', $memberId)
            ->where('family_id', $currentMember->family_id)
            ->first();

        if (!$targetMember) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anggota tidak ditemukan.',
            ], 404);
        }

        // Tidak boleh mengeluarkan diri sendiri (gunakan /family/leave)
        if ($targetMember->user_id === $currentUser->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak bisa mengeluarkan diri sendiri. Gunakan fitur "keluar dari keluarga".',
            ], 422);
        }

        // Admin tidak bisa mengeluarkan admin lain
        if ($targetMember->role === 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Tidak bisa mengeluarkan admin lain. Ubah role-nya terlebih dahulu.',
            ], 422);
        }

        $memberName = $targetMember->user->name;
        $targetMember->delete();

        return response()->json([
            'status' => 'success',
            'message' => "{$memberName} telah dikeluarkan dari keluarga.",
        ]);
    }

    /**
     * Keluar dari keluarga (self leave).
     *
     * Member atau viewer bisa keluar sendiri dari keluarga.
     * Admin bisa keluar hanya jika ada admin lain (keluarga tidak boleh tanpa admin).
     */
    public function leave(Request $request): JsonResponse
    {
        $user = $request->user();
        $familyMember = $user->familyMember;

        if (!$familyMember) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kamu tidak tergabung dalam keluarga manapun.',
            ], 422);
        }

        // Jika user adalah admin, cek apakah ada admin lain
        if ($familyMember->role === 'admin') {
            $adminCount = FamilyMember::where('family_id', $familyMember->family_id)
                ->where('role', 'admin')
                ->count();

            if ($adminCount <= 1) {
                // Cek apakah ada anggota lain selain admin ini
                $totalMembers = FamilyMember::where('family_id', $familyMember->family_id)->count();

                if ($totalMembers > 1) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Kamu adalah satu-satunya admin. Jadikan anggota lain sebagai admin terlebih dahulu sebelum keluar.',
                    ], 422);
                }

                // Admin terakhir DAN satu-satunya anggota → hapus keluarga sekalian
                // (Keluarga tanpa anggota tidak berguna)
                $familyMember->family->delete();
                $familyMember->delete();

                return response()->json([
                    'status' => 'success',
                    'message' => 'Kamu telah keluar. Karena tidak ada anggota lain, keluarga telah dihapus.',
                ]);
            }
        }

        $familyMember->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Kamu telah keluar dari keluarga.',
        ]);
    }

    /**
     * Generate kode invite 6 karakter unik.
     * Sama seperti di AuthController — tanpa karakter ambigu (0/O, 1/I/L).
     */
    private function generateInviteCode(): string
    {
        $characters = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $characters[random_int(0, strlen($characters) - 1)];
            }
        } while (Family::where('invite_code', $code)->exists());

        return $code;
    }
}
