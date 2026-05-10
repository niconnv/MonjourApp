<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * ==========================================================================
 * Tag Model — Label Transaksi
 * ==========================================================================
 *
 * Tag adalah label fleksibel untuk kategorisasi transaksi.
 * Berbeda dengan wallet (kantong uang), tag hanya untuk pengelompokan.
 *
 * CONTOH: #belanja-online, #sekolah-anak, #darurat, #hiburan
 *
 * Relasi many-to-many dengan Transaction lewat tabel pivot transaction_tag.
 * Tag bersifat per keluarga — setiap keluarga punya set tag sendiri.
 */
class Tag extends Model
{
    use HasUuids;

    protected $fillable = [
        'family_id',
        'name',
        'color',
    ];

    // ==================== RELASI ====================

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    /**
     * Semua transaksi yang memakai tag ini.
     * Relasi many-to-many lewat tabel pivot transaction_tag.
     */
    public function transactions(): BelongsToMany
    {
        return $this->belongsToMany(Transaction::class, 'transaction_tag');
    }
}
