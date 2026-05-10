<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * ==========================================================================
 * TransactionAttachment Model — Lampiran Transaksi
 * ==========================================================================
 *
 * File bukti yang dilampirkan ke transaksi (foto struk, PDF kwitansi, dll).
 * Satu transaksi bisa punya banyak lampiran.
 *
 * FILE DISIMPAN DI:
 * storage/app/attachments/ (via Laravel Storage facade)
 *
 * BATASAN:
 * - Max size: 5MB per file
 * - Format: JPG, PNG, WEBP, PDF
 */
class TransactionAttachment extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'transaction_id',
        'file_path',
        'file_name',
        'file_type',
        'file_size',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
        ];
    }

    // ==================== RELASI ====================

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }
}
