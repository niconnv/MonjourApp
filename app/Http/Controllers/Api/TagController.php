<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreTagRequest;
use App\Http\Requests\Api\UpdateTagRequest;
use App\Models\Tag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * ==========================================================================
 * TagController — Kelola Tag/Label Transaksi
 * ==========================================================================
 *
 * Tag adalah label fleksibel untuk kategorisasi transaksi,
 * berbeda dengan wallet (kantong uang). Satu transaksi bisa punya banyak tag.
 *
 * CONTOH:
 * - "belanja-online"
 * - "sekolah-anak"
 * - "darurat"
 *
 * AKSES:
 * - Semua anggota keluarga bisa membuat, melihat, dan memakai tag.
 * - Hanya admin yang bisa update & delete tag (agar tidak kacau).
 *
 * @tags Tags
 */
class TagController extends Controller
{
    /**
     * List semua tag keluarga.
     *
     * Menampilkan daftar tag milik keluarga user yang login,
     * beserta jumlah transaksi yang memakai tag tersebut.
     *
     * Query params (opsional):
     * - search : cari tag berdasarkan nama (LIKE %...%)
     * - sort   : name | transactions_count | created_at (default: name)
     * - order  : asc | desc (default: asc)
     */
    public function index(Request $request): JsonResponse
    {
        $familyId = $request->user()->familyMember->family_id;

        $query = Tag::where('family_id', $familyId)
            // withCount → tambahkan kolom transactions_count secara otomatis
            ->withCount('transactions');

        // Pencarian tag by nama
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        // Validasi kolom sort yang diizinkan (jaga-jaga SQL injection)
        $sort = $request->input('sort', 'name');
        $order = $request->input('order', 'asc');
        $allowedSorts = ['name', 'transactions_count', 'created_at'];
        if (!in_array($sort, $allowedSorts)) {
            $sort = 'name';
        }

        $tags = $query->orderBy($sort, $order)->get();

        return response()->json([
            'status' => 'success',
            'data' => $tags,
        ]);
    }

    /**
     * Buat tag baru.
     *
     * Semua anggota keluarga bisa membuat tag.
     * Nama tag harus unik dalam keluarga (validasi di StoreTagRequest).
     */
    public function store(StoreTagRequest $request): JsonResponse
    {
        $familyId = $request->user()->familyMember->family_id;

        $tag = Tag::create([
            'family_id' => $familyId,
            'name' => $request->name,
            'color' => $request->color,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Tag \"{$tag->name}\" berhasil dibuat.",
            'data' => $tag,
        ], 201);
    }

    /**
     * Detail satu tag.
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $tag = $this->findFamilyTag($request, $id);
        if (!$tag) {
            return $this->notFoundResponse();
        }

        // Tambahkan info jumlah transaksi yang memakai tag ini
        $tag->loadCount('transactions');

        return response()->json([
            'status' => 'success',
            'data' => $tag,
        ]);
    }

    /**
     * Update tag (nama/warna).
     * Hanya admin yang bisa update.
     */
    public function update(UpdateTagRequest $request, string $id): JsonResponse
    {
        $tag = $this->findFamilyTag($request, $id);
        if (!$tag) {
            return $this->notFoundResponse();
        }

        $tag->update($request->validated());

        return response()->json([
            'status' => 'success',
            'message' => "Tag \"{$tag->name}\" berhasil diperbarui.",
            'data' => $tag,
        ]);
    }

    /**
     * Hapus tag.
     *
     * Hanya admin yang bisa hapus.
     * Saat tag dihapus, relasi di pivot transaction_tag otomatis ikut terhapus
     * (karena foreign key cascadeOnDelete).
     */
    public function destroy(Request $request, string $id): JsonResponse
    {
        $tag = $this->findFamilyTag($request, $id);
        if (!$tag) {
            return $this->notFoundResponse();
        }

        $tagName = $tag->name;
        $tag->delete();

        return response()->json([
            'status' => 'success',
            'message' => "Tag \"{$tagName}\" berhasil dihapus.",
        ]);
    }

    // ==================== HELPER METHODS ====================

    /**
     * Cari tag milik keluarga user.
     * Return null kalau tag tidak ditemukan atau bukan milik keluarga ini.
     */
    private function findFamilyTag(Request $request, string $id): ?Tag
    {
        $familyId = $request->user()->familyMember->family_id;

        return Tag::where('family_id', $familyId)
            ->where('id', $id)
            ->first();
    }

    private function notFoundResponse(string $message = 'Tag tidak ditemukan.'): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], 404);
    }
}
