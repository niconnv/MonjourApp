<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Models\Wallet;
use Illuminate\Console\Command;

/**
 * ==========================================================================
 * Command: trash:purge
 * ==========================================================================
 *
 * Force delete item soft-deleted yang usianya > 30 hari.
 *
 * Dijalankan otomatis setiap hari pukul 03:00 WIB (lihat routes/console.php).
 * Bisa juga dijalankan manual via:
 *   php artisan trash:purge
 *   php artisan trash:purge --days=60   (custom retention)
 *   php artisan trash:purge --dry-run   (hanya tampilkan, tidak hapus)
 *
 * RESOURCE yang di-purge:
 * - Transaction (app\Models\Transaction)
 * - Wallet      (app\Models\Wallet)
 *
 * Kedua model pakai trait SoftDeletes, jadi forceDelete() benar-benar
 * menghapus baris dari DB (tidak bisa di-restore lagi).
 *
 * CATATAN:
 * Berbeda dengan TrashController::purgeExpired yang scope-nya per-keluarga,
 * command ini purge SEMUA keluarga sekaligus (system-wide cleanup).
 */
class PurgeOldTrash extends Command
{
    protected $signature = 'trash:purge
                            {--days=30 : Retention hari (default 30)}
                            {--dry-run : Tampilkan berapa yang akan dihapus tanpa benar-benar menghapus}';

    protected $description = 'Force delete item soft-deleted yang usianya melebihi retention period';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $dryRun = (bool) $this->option('dry-run');
        $cutoff = now()->subDays($days);

        $this->info("Purging trash dengan deleted_at < {$cutoff->toDateTimeString()}");
        if ($dryRun) {
            $this->warn('Mode DRY RUN — tidak ada data yang benar-benar dihapus.');
        }

        // Hitung dulu (berguna untuk dry run dan logging)
        $txCount = Transaction::onlyTrashed()->where('deleted_at', '<', $cutoff)->count();
        $walletCount = Wallet::onlyTrashed()->where('deleted_at', '<', $cutoff)->count();

        $this->line("Transactions: {$txCount}");
        $this->line("Wallets: {$walletCount}");

        if ($dryRun || ($txCount === 0 && $walletCount === 0)) {
            $this->info('Tidak ada aksi yang dilakukan.');
            return self::SUCCESS;
        }

        // Eksekusi force delete
        Transaction::onlyTrashed()->where('deleted_at', '<', $cutoff)->forceDelete();
        Wallet::onlyTrashed()->where('deleted_at', '<', $cutoff)->forceDelete();

        $total = $txCount + $walletCount;
        $this->info("Selesai. Total {$total} item di-purge permanent.");

        return self::SUCCESS;
    }
}
