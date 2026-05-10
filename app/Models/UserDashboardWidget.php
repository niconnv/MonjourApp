<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ==========================================================================
 * UserDashboardWidget Model — Kustomisasi Widget Dashboard
 * ==========================================================================
 *
 * Setiap user bisa mengatur tampilan dashboard-nya sendiri:
 * urutan widget dan widget mana yang ditampilkan/disembunyikan.
 *
 * WIDGET YANG TERSEDIA:
 * - summary_cards       : Card saldo, pemasukan, pengeluaran
 * - pie_chart           : Pie chart pengeluaran per wallet
 * - bar_chart           : Bar chart tren 6 bulan
 * - wallet_overview     : Progress bar budget semua wallet
 * - recent_transactions : 10 transaksi terakhir
 * - savings_progress    : Progress target tabungan
 * - budget_alerts       : Wallet yang mendekati limit
 */
class UserDashboardWidget extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'widget_type',
        'position',
        'is_visible',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_visible' => 'boolean',
        ];
    }

    // ==================== RELASI ====================

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ==================== CONSTANTS ====================

    /**
     * Daftar widget yang tersedia beserta urutan default.
     * Digunakan saat inisialisasi dashboard user baru.
     */
    public const DEFAULT_WIDGETS = [
        ['widget_type' => 'summary_cards', 'position' => 1, 'is_visible' => true],
        ['widget_type' => 'pie_chart', 'position' => 2, 'is_visible' => true],
        ['widget_type' => 'bar_chart', 'position' => 3, 'is_visible' => true],
        ['widget_type' => 'wallet_overview', 'position' => 4, 'is_visible' => true],
        ['widget_type' => 'recent_transactions', 'position' => 5, 'is_visible' => true],
        ['widget_type' => 'savings_progress', 'position' => 6, 'is_visible' => true],
        ['widget_type' => 'budget_alerts', 'position' => 7, 'is_visible' => true],
    ];
}
