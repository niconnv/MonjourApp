<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\TransactionAttachment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * ==========================================================================
 * TransactionAttachmentController — Kelola Lampiran Transaksi
 * ==========================================================================
 *
 * Upload, download, dan hapus file lampiran untuk sebuah transaksi.
 * Satu transaksi bisa punya banyak lampiran (multi-file).
 *
 * BATASAN:
 * - Max size per file: 5MB
 * - Tipe yang diizinkan: JPG, PNG, WEBP, PDF
 * - Max 10 lampiran per transaksi (hindari abuse)
 *
 * STORAGE:
 * File disimpan di storage/app/attachments/{transaction_id}/{uuid}.{ext}
 * Nama asli disimpan di kolom file_name untuk keperluan download.
 *
 * @tags Transactions
 */
class TransactionAttachmentController extends Controller
{
    private const MAX_FILE_SIZE_KB = 5120; // 5 MB
    private const MAX_ATTACHMENTS_PER_TRANSACTION = 10;
    private const ALLOWED_MIMES = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];

    /**
     * Upload satu atau banyak lampiran ke transaksi.
     *
     * POST /api/v1/transactions/{id}/attachments
     * Multipart form-data: files[] (array of files)
     */
    public function store(Request $request, string $transactionId): JsonResponse
    {
        $transaction = $this->findFamilyTransaction($request, $transactionId);
        if (!$transaction) {
            return $this->notFoundResponse('Transaksi tidak ditemukan.');
        }

        // Validasi file — max 5MB, tipe terbatas
        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => [
                'required',
                'file',
                'mimes:' . implode(',', self::ALLOWED_MIMES),
                'max:' . self::MAX_FILE_SIZE_KB,
            ],
        ], [
            'files.required' => 'File wajib diupload.',
            'files.max' => 'Maksimal 10 file per upload.',
            'files.*.mimes' => 'File harus berupa JPG, PNG, WEBP, atau PDF.',
            'files.*.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        // Cek total attachment tidak melebihi batas
        $currentCount = $transaction->attachments()->count();
        $newCount = count($request->file('files'));
        if ($currentCount + $newCount > self::MAX_ATTACHMENTS_PER_TRANSACTION) {
            return response()->json([
                'status' => 'error',
                'message' => 'Transaksi ini sudah mencapai batas maksimal ' . self::MAX_ATTACHMENTS_PER_TRANSACTION . ' lampiran.',
            ], 422);
        }

        // Simpan setiap file
        $uploaded = [];
        foreach ($request->file('files') as $file) {
            $extension = $file->getClientOriginalExtension();
            $uniqueName = Str::uuid() . '.' . $extension;
            $path = "attachments/{$transaction->id}/{$uniqueName}";

            // Simpan ke storage/app/ (disk 'local' = private, tidak exposed ke public)
            Storage::disk('local')->putFileAs(
                "attachments/{$transaction->id}",
                $file,
                $uniqueName
            );

            $attachment = TransactionAttachment::create([
                'transaction_id' => $transaction->id,
                'file_path' => $path,
                'file_name' => $file->getClientOriginalName(),
                'file_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
            ]);

            $uploaded[] = $attachment;
        }

        return response()->json([
            'status' => 'success',
            'message' => count($uploaded) . ' file berhasil diupload.',
            'data' => $uploaded,
        ], 201);
    }

    /**
     * Download lampiran.
     *
     * GET /api/v1/transactions/{id}/attachments/{attachmentId}
     * Return: file stream (bukan JSON)
     */
    public function download(Request $request, string $transactionId, string $attachmentId): StreamedResponse|JsonResponse
    {
        $transaction = $this->findFamilyTransaction($request, $transactionId);
        if (!$transaction) {
            return $this->notFoundResponse('Transaksi tidak ditemukan.');
        }

        $attachment = $transaction->attachments()->where('id', $attachmentId)->first();
        if (!$attachment) {
            return $this->notFoundResponse('Lampiran tidak ditemukan.');
        }

        if (!Storage::disk('local')->exists($attachment->file_path)) {
            return $this->notFoundResponse('File fisik tidak ditemukan di server.');
        }

        // Download sebagai attachment dengan nama asli file
        return Storage::disk('local')->download($attachment->file_path, $attachment->file_name);
    }

    /**
     * Hapus lampiran (hapus file fisik + record DB).
     *
     * DELETE /api/v1/transactions/{id}/attachments/{attachmentId}
     */
    public function destroy(Request $request, string $transactionId, string $attachmentId): JsonResponse
    {
        $transaction = $this->findFamilyTransaction($request, $transactionId);
        if (!$transaction) {
            return $this->notFoundResponse('Transaksi tidak ditemukan.');
        }

        $attachment = $transaction->attachments()->where('id', $attachmentId)->first();
        if (!$attachment) {
            return $this->notFoundResponse('Lampiran tidak ditemukan.');
        }

        $fileName = $attachment->file_name;

        // Hapus file fisik dari storage
        Storage::disk('local')->delete($attachment->file_path);

        // Hapus record DB (permanent delete, bukan soft delete untuk attachment)
        $attachment->forceDelete();

        return response()->json([
            'status' => 'success',
            'message' => "Lampiran \"{$fileName}\" berhasil dihapus.",
        ]);
    }

    // ==================== HELPER METHODS ====================

    /**
     * Cari transaksi milik keluarga user.
     * Pakai withTrashed agar attachment transaksi di trash tetap bisa didownload
     * (berguna untuk audit).
     */
    private function findFamilyTransaction(Request $request, string $id): ?Transaction
    {
        $familyId = $request->user()->familyMember->family_id;

        return Transaction::withTrashed()
            ->where('family_id', $familyId)
            ->where('id', $id)
            ->first();
    }

    private function notFoundResponse(string $message): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
        ], 404);
    }
}
