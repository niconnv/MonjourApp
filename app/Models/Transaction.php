<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * ==========================================================================
 * Transaction Model — Transaksi Keuangan
 * ==========================================================================
 *
 * Model inti aplikasi — setiap pencatatan uang masuk/keluar.
 *
 * TIPE:
 * - income       : Uang masuk (gaji, bonus, transferan)
 * - expense      : Uang keluar (belanja, tagihan, cicilan)
 * - transfer_out : Uang keluar karena dipindah ke wallet lain (pasangan transfer_in)
 * - transfer_in  : Uang masuk karena dipindah dari wallet lain (pasangan transfer_out)
 *
 * CATATAN TRANSFER:
 * Dua transaksi bertipe transfer_out & transfer_in yang berpasangan dihubungkan
 * dengan `transfer_group_id` (UUID sama). Transfer TIDAK dihitung sebagai
 * income/expense keluarga (karena uangnya tidak masuk/keluar keluarga, cuma
 * pindah kantong), tapi TETAP memengaruhi saldo tiap wallet.
 *
 * RELASI PENTING:
 * - belongsTo Wallet → transaksi ini masuk ke kantong mana
 * - belongsTo User   → siapa yang mencatat
 * - hasMany Attachment → bukti transaksi (struk, foto)
 * - belongsToMany Tag → label kategorisasi tambahan
 */
class Transaction extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'family_id',
        'user_id',
        'wallet_id',
        'recurring_transaction_id',
        'transfer_group_id',
        'type',
        'amount',
        'description',
        'note',
        'transaction_date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'transaction_date' => 'date',
        ];
    }

    // ==================== RELASI ====================

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * Recurring transaction template yang membuat transaksi ini.
     * Null jika transaksi dicatat manual oleh user.
     */
    public function recurringTransaction(): BelongsTo
    {
        return $this->belongsTo(RecurringTransaction::class);
    }

    /**
     * Lampiran file (struk, foto, PDF).
     * Satu transaksi bisa punya banyak lampiran.
     */
    public function attachments(): HasMany
    {
        return $this->hasMany(TransactionAttachment::class);
    }

    /**
     * Tag yang ditempel ke transaksi ini.
     * Relasi many-to-many lewat tabel pivot transaction_tag.
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'transaction_tag');
    }

    // ==================== HELPER METHODS ====================

    public function isIncome(): bool
    {
        return $this->type === 'income';
    }

    public function isExpense(): bool
    {
        return $this->type === 'expense';
    }

    public function isTransfer(): bool
    {
        return in_array($this->type, ['transfer_out', 'transfer_in'], true);
    }

    /**
     * Pasangan transaksi dalam grup transfer yang sama.
     * Kalau saya transfer_out, pasangan saya adalah transfer_in (dan sebaliknya).
     * Dipakai saat delete/restore supaya cascade konsisten.
     */
    public function transferPair(): ?Transaction
    {
        if (! $this->transfer_group_id) {
            return null;
        }

        return static::withTrashed()
            ->where('transfer_group_id', $this->transfer_group_id)
            ->where('id', '!=', $this->id)
            ->first();
    }
}
