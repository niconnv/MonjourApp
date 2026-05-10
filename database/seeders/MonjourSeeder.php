<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\BillReminder;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Notification;
use App\Models\RecurringTransaction;
use App\Models\Tag;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserDashboardWidget;
use App\Models\Wallet;
use App\Models\WalletBudget;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * ==========================================================================
 * MonjourSeeder — Data Contoh MonjourApp
 * ==========================================================================
 *
 * Seeder ini membuat data contoh LENGKAP untuk testing, demo, dan development.
 *
 * FITUR DEMO YANG DI-COVER:
 * - 3 user dengan 3 role berbeda (admin/member/viewer) — password "password"
 * - 6 bulan histori transaksi (untuk chart monthly trend dashboard)
 * - Wallet "Makan" sengaja dibuat melebihi threshold 80% bulan ini
 *   → demo budget alert & notifikasi
 * - Notifikasi contoh (budget alert, bill reminder, monthly summary)
 * - Activity log contoh (riwayat aktivitas keluarga)
 * - 1 wallet + 1 transaksi soft-deleted → demo endpoint trash
 * - Recurring transaction & bill reminder aktif
 *
 * CATATAN PENTING:
 * - Semua tanggal dihitung relatif ke hari ini (`Carbon::today()`),
 *   jadi data tetap relevan kapan pun seeder dijalankan.
 * - Observer activity-log di-bypass oleh `WithoutModelEvents` di
 *   DatabaseSeeder, jadi kita insert ActivityLog secara manual.
 */
class MonjourSeeder extends Seeder
{
    public function run(): void
    {
        $today = Carbon::today();
        $thisMonthStart = $today->copy()->startOfMonth();

        // ==================== USERS ====================
        // Password default semua user: "password" (dari UserFactory)
        $admin = User::factory()->create([
            'name' => 'Budi Santoso',
            'email' => 'budi@monjourapp.test',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
            'theme' => 'light',
        ]);

        $member = User::factory()->create([
            'name' => 'Siti Rahayu',
            'email' => 'siti@monjourapp.test',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
            'theme' => 'light',
        ]);

        $viewer = User::factory()->create([
            'name' => 'Andi Santoso',
            'email' => 'andi@monjourapp.test',
            'timezone' => 'Asia/Jakarta',
            'locale' => 'id',
            'theme' => 'dark',
        ]);

        // ==================== FAMILY ====================
        $family = Family::create([
            'name' => 'Keluarga Santoso',
            'invite_code' => strtoupper(Str::random(6)),
            'created_by' => $admin->id,
        ]);

        FamilyMember::create(['family_id' => $family->id, 'user_id' => $admin->id, 'role' => 'admin']);
        FamilyMember::create(['family_id' => $family->id, 'user_id' => $member->id, 'role' => 'member']);
        FamilyMember::create(['family_id' => $family->id, 'user_id' => $viewer->id, 'role' => 'viewer']);

        // ==================== WALLETS ====================
        // Saldo awal (initial_balance) diisi realistis supaya saldo di UI mirip
        // rekening bank — tidak mulai dari 0 saat seeder dijalankan.
        $walletMakan = Wallet::create([
            'family_id' => $family->id,
            'name' => 'Makan & Dapur',
            'color' => '#EF4444',
            'icon' => 'fire',
            'type' => 'regular',
            'default_budget' => 2000000,
            'initial_balance' => 500000,
            'alert_threshold' => 80,
            'is_pinned' => true,
        ]);

        $walletTransport = Wallet::create([
            'family_id' => $family->id,
            'name' => 'Transportasi',
            'color' => '#3B82F6',
            'icon' => 'truck',
            'type' => 'regular',
            'default_budget' => 500000,
            'initial_balance' => 200000,
            'alert_threshold' => 80,
        ]);

        $walletListrik = Wallet::create([
            'family_id' => $family->id,
            'name' => 'Listrik & Air',
            'color' => '#F59E0B',
            'icon' => 'bolt',
            'type' => 'regular',
            'default_budget' => 500000,
            'initial_balance' => 300000,
            'alert_threshold' => 90,
        ]);

        $walletHiburan = Wallet::create([
            'family_id' => $family->id,
            'name' => 'Hiburan',
            'color' => '#8B5CF6',
            'icon' => 'musical-note',
            'type' => 'regular',
            'default_budget' => 300000,
            'initial_balance' => 150000,
            'alert_threshold' => 80,
        ]);

        $walletTabungan = Wallet::create([
            'family_id' => $family->id,
            'name' => 'Tabungan Liburan',
            'color' => '#10B981',
            'icon' => 'banknotes',
            'type' => 'savings',
            'default_budget' => 0,
            'initial_balance' => 2500000,
            'savings_target' => 10000000,
            'is_pinned' => true,
        ]);

        // Budget override bulan ini — naikkan Makan jadi 2.5jt
        // (threshold 80% = 2jt, jadi pengeluaran 2.1jt bulan ini akan memicu alert)
        WalletBudget::create([
            'wallet_id' => $walletMakan->id,
            'month' => $thisMonthStart->month,
            'year' => $thisMonthStart->year,
            'amount' => 2500000,
        ]);

        // ==================== TAGS ====================
        $tagBelanja = Tag::create(['family_id' => $family->id, 'name' => 'belanja-online', 'color' => '#EC4899']);
        $tagSekolah = Tag::create(['family_id' => $family->id, 'name' => 'sekolah-anak', 'color' => '#6366F1']);
        $tagDarurat = Tag::create(['family_id' => $family->id, 'name' => 'darurat', 'color' => '#DC2626']);
        $tagRutin = Tag::create(['family_id' => $family->id, 'name' => 'rutin', 'color' => '#059669']);

        // ==================== TRANSACTIONS (6 BULAN HISTORI) ====================
        // Generate data untuk 6 bulan terakhir (bulan ini + 5 bulan sebelumnya).
        // Tujuan: chart "monthly trend" di dashboard punya data yang realistis.
        //
        // Strategi per bulan:
        //  - Income gaji 8jt (tanggal 1)
        //  - Setor tabungan 1jt (tanggal 1)
        //  - Beberapa expense tersebar sepanjang bulan
        //  - Bulan ini: pengeluaran Makan sengaja > 2jt (memicu budget alert)

        for ($monthOffset = 5; $monthOffset >= 0; $monthOffset--) {
            $monthStart = $thisMonthStart->copy()->subMonths($monthOffset);
            $isCurrentMonth = $monthOffset === 0;

            // Gaji (income) — tanggal 1 tiap bulan
            Transaction::create([
                'family_id' => $family->id,
                'user_id' => $admin->id,
                'wallet_id' => $walletMakan->id,
                'type' => 'income',
                'amount' => 8000000,
                'description' => 'Gaji bulan ' . $monthStart->translatedFormat('F Y'),
                'transaction_date' => $monthStart->copy()->day(1)->toDateString(),
            ]);

            // Setor tabungan — tanggal 1
            Transaction::create([
                'family_id' => $family->id,
                'user_id' => $admin->id,
                'wallet_id' => $walletTabungan->id,
                'type' => 'income',
                'amount' => 1000000,
                'description' => 'Setor tabungan liburan',
                'transaction_date' => $monthStart->copy()->day(1)->toDateString(),
            ]);

            // Expense Makan — bulan ini lebih besar supaya trigger alert
            $makanTotal = $isCurrentMonth ? 2100000 : rand(1500000, 1900000);
            $this->spreadExpenses(
                family: $family,
                user: $member,
                wallet: $walletMakan,
                totalAmount: $makanTotal,
                chunks: 6,
                monthStart: $monthStart,
                descriptions: ['Belanja pasar', 'Sayur & buah', 'Belanja bulanan', 'Belanja mingguan', 'Minyak & bumbu', 'Daging & ikan'],
                tagIds: [$tagRutin->id],
            );

            // Expense Transportasi
            $this->spreadExpenses(
                family: $family,
                user: $admin,
                wallet: $walletTransport,
                totalAmount: rand(350000, 480000),
                chunks: 4,
                monthStart: $monthStart,
                descriptions: ['Grab ke kantor', 'Bensin motor', 'Parkir', 'Ojol antar anak'],
            );

            // Listrik & air — 1 transaksi per bulan
            Transaction::create([
                'family_id' => $family->id,
                'user_id' => $member->id,
                'wallet_id' => $walletListrik->id,
                'type' => 'expense',
                'amount' => rand(180000, 250000),
                'description' => 'Token listrik + air',
                'transaction_date' => $monthStart->copy()->addDays(rand(2, 7))->toDateString(),
            ]);

            // Hiburan — 1-2 transaksi per bulan
            Transaction::create([
                'family_id' => $family->id,
                'user_id' => $admin->id,
                'wallet_id' => $walletHiburan->id,
                'type' => 'expense',
                'amount' => rand(80000, 220000),
                'description' => 'Nonton / makan bersama',
                'note' => 'Hiburan keluarga akhir pekan',
                'transaction_date' => $monthStart->copy()->addDays(rand(5, 20))->toDateString(),
            ]);
        }

        // ==================== TRANSFERS (antar wallet, Fase 11) ====================
        // Contoh skenario: admin pindah 500rb dari wallet Makan ke wallet Hiburan
        // untuk "isi ulang alokasi" awal bulan ini. Dicatat sebagai 2 transaksi
        // berpasangan dengan transfer_group_id sama.
        $transferGroupId = (string) Str::uuid();

        Transaction::create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
            'wallet_id' => $walletMakan->id,
            'transfer_group_id' => $transferGroupId,
            'type' => 'transfer_out',
            'amount' => 500000,
            'description' => 'Realokasi budget Hiburan',
            'note' => 'Pindah dari Makan ke Hiburan',
            'transaction_date' => $today->copy()->subDays(5)->toDateString(),
        ]);

        Transaction::create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
            'wallet_id' => $walletHiburan->id,
            'transfer_group_id' => $transferGroupId,
            'type' => 'transfer_in',
            'amount' => 500000,
            'description' => 'Realokasi budget Hiburan',
            'note' => 'Terima dari Makan',
            'transaction_date' => $today->copy()->subDays(5)->toDateString(),
        ]);

        // Tambahkan 1 transaksi belanja online bulan ini dengan tag campuran
        $onlineTx = Transaction::create([
            'family_id' => $family->id,
            'user_id' => $member->id,
            'wallet_id' => $walletMakan->id,
            'type' => 'expense',
            'amount' => 125000,
            'description' => 'Belanja bumbu online',
            'transaction_date' => $today->copy()->subDays(2)->toDateString(),
        ]);
        $onlineTx->tags()->attach([$tagBelanja->id, $tagRutin->id]);

        // ==================== RECURRING TRANSACTIONS ====================
        // next_due_date = bulan depan supaya belum jalan tapi kelihatan aktif
        RecurringTransaction::create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
            'wallet_id' => $walletMakan->id,
            'type' => 'income',
            'amount' => 8000000,
            'description' => 'Gaji bulanan',
            'frequency' => 'monthly',
            'start_date' => $thisMonthStart->copy()->subMonths(6)->toDateString(),
            'next_due_date' => $thisMonthStart->copy()->addMonth()->day(1)->toDateString(),
            'is_active' => true,
        ]);

        RecurringTransaction::create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
            'wallet_id' => $walletTabungan->id,
            'type' => 'income',
            'amount' => 1000000,
            'description' => 'Setor tabungan liburan',
            'frequency' => 'monthly',
            'start_date' => $thisMonthStart->copy()->subMonths(6)->toDateString(),
            'next_due_date' => $thisMonthStart->copy()->addMonth()->day(1)->toDateString(),
            'is_active' => true,
        ]);

        // ==================== BILL REMINDERS ====================
        BillReminder::create([
            'family_id' => $family->id,
            'wallet_id' => $walletListrik->id,
            'name' => 'Listrik PLN',
            'amount' => 200000,
            'due_day' => 20,
            'remind_days_before' => 3,
            'is_active' => true,
        ]);

        BillReminder::create([
            'family_id' => $family->id,
            'wallet_id' => $walletListrik->id,
            'name' => 'PDAM Air',
            'amount' => 75000,
            'due_day' => 15,
            'remind_days_before' => 3,
            'is_active' => true,
        ]);

        BillReminder::create([
            'family_id' => $family->id,
            'wallet_id' => null,
            'name' => 'Wifi Indihome',
            'amount' => 350000,
            'due_day' => 5,
            'remind_days_before' => 2,
            'is_active' => true,
        ]);

        // ==================== NOTIFICATIONS ====================
        // 3 tipe notifikasi berbeda supaya UI badge & list ada isinya
        // Budget alert untuk admin — baru, belum dibaca
        Notification::create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
            'type' => 'budget_alert',
            'title' => 'Peringatan Budget: Makan & Dapur',
            'body' => 'Pengeluaran Makan & Dapur sudah 84% dari budget bulan ini (Rp 2.100.000 / Rp 2.500.000).',
            'data' => ['wallet_id' => $walletMakan->id, 'percent' => 84],
        ]);

        // Bill reminder — sudah dibaca (kemarin)
        Notification::create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
            'type' => 'bill_reminder',
            'title' => 'Listrik PLN jatuh tempo 3 hari lagi',
            'body' => 'Jangan lupa bayar tagihan Listrik PLN sekitar Rp 200.000.',
            'data' => ['bill_name' => 'Listrik PLN'],
            'read_at' => $today->copy()->subDay(),
        ]);

        // Monthly summary — untuk member
        Notification::create([
            'family_id' => $family->id,
            'user_id' => $member->id,
            'type' => 'monthly_summary',
            'title' => 'Rangkuman Bulan Lalu',
            'body' => 'Bulan lalu total pemasukan Rp 9.000.000 dan pengeluaran Rp 3.050.000.',
            'data' => ['income' => 9000000, 'expense' => 3050000],
        ]);

        // ==================== ACTIVITY LOGS ====================
        // Observer otomatis di-bypass `WithoutModelEvents`, jadi insert manual
        // supaya endpoint /activity-logs punya isi untuk didemokan.
        ActivityLog::create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
            'action' => 'created',
            'subject_type' => Wallet::class,
            'subject_id' => $walletMakan->id,
            'description' => 'Budi membuat wallet "Makan & Dapur"',
            'properties' => ['name' => 'Makan & Dapur', 'default_budget' => 2000000],
        ]);

        ActivityLog::create([
            'family_id' => $family->id,
            'user_id' => $member->id,
            'action' => 'created',
            'subject_type' => Transaction::class,
            'subject_id' => $onlineTx->id,
            'description' => 'Siti mencatat pengeluaran Rp 125.000 di wallet Makan & Dapur',
            'properties' => ['amount' => 125000, 'wallet' => 'Makan & Dapur'],
        ]);

        ActivityLog::create([
            'family_id' => $family->id,
            'user_id' => $admin->id,
            'action' => 'updated',
            'subject_type' => WalletBudget::class,
            'subject_id' => $walletMakan->id,
            'description' => 'Budi menaikkan budget Makan & Dapur bulan ini jadi Rp 2.500.000',
            'properties' => ['old' => 2000000, 'new' => 2500000],
        ]);

        // ==================== TRASH (soft-deleted items) ====================
        // 1 wallet + 1 transaksi soft-deleted supaya endpoint /trash ada isinya
        $walletArsip = Wallet::create([
            'family_id' => $family->id,
            'name' => 'Wallet Lama (Arsip)',
            'color' => '#9CA3AF',
            'icon' => 'archive-box',
            'type' => 'regular',
            'default_budget' => 100000,
            'initial_balance' => 0,
        ]);
        $walletArsip->delete(); // soft delete

        $txArsip = Transaction::create([
            'family_id' => $family->id,
            'user_id' => $member->id,
            'wallet_id' => $walletHiburan->id,
            'type' => 'expense',
            'amount' => 50000,
            'description' => 'Transaksi salah input (sudah dihapus)',
            'transaction_date' => $today->copy()->subDays(10)->toDateString(),
        ]);
        $txArsip->delete(); // soft delete

        // ==================== DASHBOARD WIDGETS ====================
        foreach ([$admin, $member, $viewer] as $user) {
            foreach (UserDashboardWidget::DEFAULT_WIDGETS as $widget) {
                UserDashboardWidget::create([
                    'user_id' => $user->id,
                    ...$widget,
                ]);
            }
        }
    }

    /**
     * Helper: Sebar total pengeluaran ke beberapa transaksi kecil dalam satu bulan.
     *
     * KENAPA INI PERLU?
     * Supaya data demo terasa realistis — bulanan biasanya terdiri dari banyak
     * transaksi kecil, bukan 1 transaksi besar. Ini juga bikin endpoint
     * /transactions punya cukup banyak data untuk didemokan (pagination,
     * filter, sort).
     *
     * @param Family   $family
     * @param User     $user           User yang mencatat transaksi
     * @param Wallet   $wallet         Wallet tujuan
     * @param int      $totalAmount    Total nominal pengeluaran bulan itu
     * @param int      $chunks         Dipecah jadi berapa transaksi
     * @param Carbon   $monthStart     Tanggal awal bulan
     * @param string[] $descriptions   Kandidat deskripsi (dipilih random)
     * @param array    $tagIds         Tag yang di-attach ke tiap transaksi
     */
    private function spreadExpenses(
        Family $family,
        User $user,
        Wallet $wallet,
        int $totalAmount,
        int $chunks,
        Carbon $monthStart,
        array $descriptions,
        array $tagIds = [],
    ): void {
        $daysInMonth = $monthStart->daysInMonth;
        $perChunk = intdiv($totalAmount, $chunks);
        $remainder = $totalAmount - ($perChunk * $chunks);

        for ($i = 0; $i < $chunks; $i++) {
            // Sisa (remainder) dilempar ke transaksi terakhir supaya total pas
            $amount = $perChunk + ($i === $chunks - 1 ? $remainder : 0);

            $tx = Transaction::create([
                'family_id' => $family->id,
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'type' => 'expense',
                'amount' => $amount,
                'description' => $descriptions[$i % count($descriptions)],
                'transaction_date' => $monthStart->copy()
                    ->addDays(rand(1, $daysInMonth - 1))
                    ->toDateString(),
            ]);

            if (! empty($tagIds)) {
                $tx->tags()->attach($tagIds);
            }
        }
    }
}
