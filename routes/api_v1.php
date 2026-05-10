<?php

/**
 * ==========================================================================
 * API V1 ROUTES — MonjourApp REST API
 * ==========================================================================
 *
 * Semua rute di file ini mendapat prefix /api/v1
 * Contoh: Route::get('wallets') → GET /api/v1/wallets
 *
 * VERSIONING:
 * Menggunakan URL-based versioning (/api/v1/, /api/v2/, dst).
 * Kalau nanti ada breaking change, buat api_v2.php tanpa ganggu v1.
 *
 * AUTH:
 * Semua endpoint menggunakan JWT Bearer Token kecuali yang ditandai public.
 * Header: Authorization: Bearer <token>
 */

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillReminderController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\FamilyController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RecurringTransactionController;
use App\Http\Controllers\Api\RoleRequestController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TransactionAttachmentController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\TransferController;
use App\Http\Controllers\Api\WalletBudgetController;
use App\Http\Controllers\Api\WalletController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes (tidak butuh JWT token)
|--------------------------------------------------------------------------
| Endpoint yang bisa diakses tanpa login: register & login.
*/

// Middleware 'throttle:auth' = 5 request/menit per IP (anti brute-force)
// Definisi limiter ada di AppServiceProvider::boot()
Route::prefix('auth')->middleware('throttle:auth')->group(function () {
    // POST /api/v1/auth/register — Daftar akun baru
    Route::post('register', [AuthController::class, 'register']);

    // POST /api/v1/auth/login — Login dan dapatkan JWT token
    Route::post('login', [AuthController::class, 'login']);
});

/*
|--------------------------------------------------------------------------
| Protected Routes (butuh JWT token)
|--------------------------------------------------------------------------
| Semua endpoint di bawah ini membutuhkan JWT token valid.
*/
// 'user-prefs' menerapkan locale & timezone dari user ke runtime (Fase 9)
// 'throttle:api' membatasi 60 request/menit per user (anti spam/abuse, Fase 10)
Route::middleware(['auth:api', 'user-prefs', 'throttle:api'])->group(function () {

    // Auth — endpoint yang butuh token
    Route::prefix('auth')->group(function () {
        // POST /api/v1/auth/logout — Invalidate token
        Route::post('logout', [AuthController::class, 'logout']);

        // POST /api/v1/auth/refresh — Perpanjang token
        Route::post('refresh', [AuthController::class, 'refresh']);

        // GET  /api/v1/auth/me — Data user yang sedang login
        Route::get('me', [AuthController::class, 'me']);
    });

    /*
    |----------------------------------------------------------------------
    | Profile — Kelola profil user
    |----------------------------------------------------------------------
    | Semua user yang login bisa mengakses endpoint ini.
    */
    Route::prefix('profile')->group(function () {
        // PUT    /api/v1/profile — Update data profil
        Route::put('/', [ProfileController::class, 'update']);

        // POST   /api/v1/profile/avatar — Upload foto profil
        // throttle:upload = 30 req/menit per user (batasi bandwidth upload)
        Route::post('avatar', [ProfileController::class, 'uploadAvatar'])
            ->middleware('throttle:upload');

        // DELETE /api/v1/profile/avatar — Hapus foto profil
        Route::delete('avatar', [ProfileController::class, 'deleteAvatar']);

        // PUT    /api/v1/profile/password — Ubah password
        Route::put('password', [ProfileController::class, 'changePassword']);
    });

    /*
    |----------------------------------------------------------------------
    | Family — Join keluarga (belum perlu punya family)
    |----------------------------------------------------------------------
    */
    // POST /api/v1/family/join — Join keluarga via kode invite
    Route::post('family/join', [FamilyController::class, 'join']);

    // POST /api/v1/family/create — Buat keluarga baru (user jadi admin)
    Route::post('family/create', [FamilyController::class, 'create']);

    /*
    |----------------------------------------------------------------------
    | Family — Kelola keluarga (harus sudah punya family)
    |----------------------------------------------------------------------
    | Middleware has-family memastikan user sudah bergabung dengan keluarga.
    | Beberapa endpoint butuh role admin (middleware family-role:admin).
    */
    Route::prefix('family')->middleware('has-family')->group(function () {
        // GET    /api/v1/family — Detail keluarga + daftar anggota
        Route::get('/', [FamilyController::class, 'show']);

        // PUT    /api/v1/family — Update nama keluarga (Admin only)
        Route::put('/', [FamilyController::class, 'update'])
            ->middleware('family-role:admin');

        // POST   /api/v1/family/regenerate-code — Buat kode invite baru (Admin only)
        Route::post('regenerate-code', [FamilyController::class, 'regenerateCode'])
            ->middleware('family-role:admin');

        // POST   /api/v1/family/leave — Keluar dari keluarga
        Route::post('leave', [FamilyController::class, 'leave']);

        // PUT    /api/v1/family/members/{id}/role — Ubah role anggota (Admin only)
        Route::put('members/{memberId}/role', [FamilyController::class, 'updateRole'])
            ->middleware('family-role:admin');

        // DELETE /api/v1/family/members/{id} — Keluarkan anggota (Admin only)
        Route::delete('members/{memberId}', [FamilyController::class, 'removeMember'])
            ->middleware('family-role:admin');

        /*
        |------------------------------------------------------------------
        | Role Requests — Pengajuan Jadi Kepala Keluarga
        |------------------------------------------------------------------
        | Member/viewer bisa mengajukan diri jadi admin (kepala keluarga).
        | Admin bisa approve (role di-swap) atau reject pengajuan.
        */
        // POST   /api/v1/family/role-requests — Ajukan jadi kepala keluarga
        Route::post('role-requests', [RoleRequestController::class, 'store']);

        // GET    /api/v1/family/role-requests — Daftar pengajuan (Admin only)
        Route::get('role-requests', [RoleRequestController::class, 'index'])
            ->middleware('family-role:admin');

        // GET    /api/v1/family/role-requests/my — Lihat pengajuan sendiri
        Route::get('role-requests/my', [RoleRequestController::class, 'myRequest']);

        // DELETE /api/v1/family/role-requests/{id} — Batalkan pengajuan
        Route::delete('role-requests/{id}', [RoleRequestController::class, 'cancel']);

        // POST   /api/v1/family/role-requests/{id}/approve — Setujui (Admin only)
        Route::post('role-requests/{id}/approve', [RoleRequestController::class, 'approve'])
            ->middleware('family-role:admin');

        // POST   /api/v1/family/role-requests/{id}/reject — Tolak (Admin only)
        Route::post('role-requests/{id}/reject', [RoleRequestController::class, 'reject'])
            ->middleware('family-role:admin');
    });

    /*
    |----------------------------------------------------------------------
    | Dashboard — Data ringkasan halaman utama
    |----------------------------------------------------------------------
    | Semua anggota keluarga bisa melihat dashboard.
    */
    Route::prefix('dashboard')->middleware('has-family')->group(function () {
        // GET /api/v1/dashboard/summary — Semua data dashboard dalam 1 response
        Route::get('summary', [DashboardController::class, 'summary']);
    });

    /*
    |----------------------------------------------------------------------
    | Dashboard Widgets — Kustomisasi widget per user (Fase 9)
    |----------------------------------------------------------------------
    | User bisa atur urutan dan visibility widget di dashboard.
    | Tidak butuh family — ini setting per user, berlaku di family manapun.
    */
    Route::prefix('dashboard-widgets')->group(function () {
        // GET /api/v1/dashboard-widgets — Ambil konfigurasi widget
        Route::get('/', [\App\Http\Controllers\Api\DashboardWidgetController::class, 'index']);

        // PUT /api/v1/dashboard-widgets — Bulk update urutan & visibility
        Route::put('/', [\App\Http\Controllers\Api\DashboardWidgetController::class, 'update']);
    });

    /*
    |----------------------------------------------------------------------
    | Reports — Laporan rekap keuangan keluarga
    |----------------------------------------------------------------------
    | Semua anggota keluarga bisa melihat laporan.
    */
    Route::prefix('reports')->middleware('has-family')->group(function () {
        // GET /api/v1/reports — Data laporan lengkap (filter periode)
        Route::get('/', [\App\Http\Controllers\Api\ReportController::class, 'index']);

        // GET /api/v1/reports/export-csv — Download CSV
        // throttle:export = 10 req/menit per user (endpoint berat CPU/memori)
        Route::get('export-csv', [\App\Http\Controllers\Api\ReportController::class, 'exportCsv'])
            ->middleware('throttle:export');

        // GET /api/v1/reports/export-pdf — Download PDF
        // throttle:export = 10 req/menit per user (render PDF lebih berat lagi)
        Route::get('export-pdf', [\App\Http\Controllers\Api\ReportController::class, 'exportPdf'])
            ->middleware('throttle:export');
    });

    /*
    |----------------------------------------------------------------------
    | Trash — Manajemen item soft-deleted lintas resource (Fase 10)
    |----------------------------------------------------------------------
    | Semua anggota keluarga bisa lihat trash, tapi hanya admin yang boleh
    | mengosongkan / purge. Restore & force-delete per-item ada di controller
    | masing-masing (WalletController, TransactionController).
    */
    Route::prefix('trash')->middleware('has-family')->group(function () {
        // GET /api/v1/trash — List item trash (wallets + transactions)
        Route::get('/', [\App\Http\Controllers\Api\TrashController::class, 'index']);

        // DELETE /api/v1/trash — Kosongkan trash (Admin only)
        Route::delete('/', [\App\Http\Controllers\Api\TrashController::class, 'empty'])
            ->middleware('family-role:admin');

        // DELETE /api/v1/trash/expired — Purge item > 30 hari (Admin only)
        Route::delete('expired', [\App\Http\Controllers\Api\TrashController::class, 'purgeExpired'])
            ->middleware('family-role:admin');
    });

    /*
    |----------------------------------------------------------------------
    | Activity Logs — Riwayat aktivitas keluarga
    |----------------------------------------------------------------------
    | Semua anggota bisa melihat riwayat aktivitas.
    */
    Route::prefix('activity-logs')->middleware('has-family')->group(function () {
        // GET /api/v1/activity-logs — Daftar riwayat (paginated, filter)
        Route::get('/', [\App\Http\Controllers\Api\ActivityLogController::class, 'index']);
    });

    /*
    |----------------------------------------------------------------------
    | Notifications — Notifikasi in-app
    |----------------------------------------------------------------------
    | Semua anggota keluarga bisa melihat notifikasi.
    */
    Route::prefix('notifications')->middleware('has-family')->group(function () {
        // GET  /api/v1/notifications — Daftar notifikasi (paginated)
        Route::get('/', [\App\Http\Controllers\Api\NotificationController::class, 'index']);

        // GET  /api/v1/notifications/unread-count — Badge count
        Route::get('unread-count', [\App\Http\Controllers\Api\NotificationController::class, 'unreadCount']);

        // POST /api/v1/notifications/read-all — Tandai semua dibaca
        Route::post('read-all', [\App\Http\Controllers\Api\NotificationController::class, 'markAllAsRead']);

        // POST /api/v1/notifications/generate — Generate notifikasi manual
        Route::post('generate', [\App\Http\Controllers\Api\NotificationController::class, 'generate']);

        // POST /api/v1/notifications/{id}/read — Tandai 1 sudah dibaca
        Route::post('{id}/read', [\App\Http\Controllers\Api\NotificationController::class, 'markAsRead']);
    });

    /*
    |----------------------------------------------------------------------
    | Wallets — Kelola dompet/kantong keluarga
    |----------------------------------------------------------------------
    | Middleware has-family memastikan user punya keluarga.
    | CRUD (store, update, destroy, restore, forceDelete) hanya untuk admin.
    | Read (index, show) dan toggle pin untuk semua anggota.
    */
    Route::prefix('wallets')->middleware('has-family')->group(function () {
        // GET    /api/v1/wallets — List semua wallet (+ filter)
        Route::get('/', [WalletController::class, 'index']);

        // POST   /api/v1/wallets — Buat wallet baru (Admin only)
        Route::post('/', [WalletController::class, 'store'])
            ->middleware('family-role:admin');

        // GET    /api/v1/wallets/{id} — Detail wallet
        Route::get('{id}', [WalletController::class, 'show']);

        // GET    /api/v1/wallets/{id}/balance-history — Histori saldo (untuk chart)
        // Query: period (7d/30d/90d/1y/all), granularity (daily/weekly/monthly)
        Route::get('{id}/balance-history', [WalletController::class, 'balanceHistory']);

        // PUT    /api/v1/wallets/{id} — Update wallet (Admin only)
        Route::put('{id}', [WalletController::class, 'update'])
            ->middleware('family-role:admin');

        // DELETE /api/v1/wallets/{id} — Soft delete wallet (Admin only)
        Route::delete('{id}', [WalletController::class, 'destroy'])
            ->middleware('family-role:admin');

        // PATCH  /api/v1/wallets/{id}/restore — Restore dari trash (Admin only)
        Route::patch('{id}/restore', [WalletController::class, 'restore'])
            ->middleware('family-role:admin');

        // DELETE /api/v1/wallets/{id}/force — Hapus permanen (Admin only)
        Route::delete('{id}/force', [WalletController::class, 'forceDelete'])
            ->middleware('family-role:admin');

        // PATCH  /api/v1/wallets/{id}/pin — Toggle pin wallet (semua anggota)
        Route::patch('{id}/pin', [WalletController::class, 'togglePin']);

        /*
        |------------------------------------------------------------------
        | Wallet Budgets — Budget override per bulan
        |------------------------------------------------------------------
        */
        // GET    /api/v1/wallets/{id}/budgets — List budget per bulan
        Route::get('{id}/budgets', [WalletBudgetController::class, 'index']);

        // PUT    /api/v1/wallets/{id}/budgets/{year}/{month} — Set budget (Admin only)
        Route::put('{id}/budgets/{year}/{month}', [WalletBudgetController::class, 'upsert'])
            ->middleware('family-role:admin');

        // DELETE /api/v1/wallets/{id}/budgets/{year}/{month} — Reset ke default (Admin only)
        Route::delete('{id}/budgets/{year}/{month}', [WalletBudgetController::class, 'destroy'])
            ->middleware('family-role:admin');
    });

    /*
    |----------------------------------------------------------------------
    | Transactions — CRUD transaksi keuangan
    |----------------------------------------------------------------------
    | Admin & member bisa CRUD. Viewer hanya bisa lihat (index, show).
    | Middleware has-family memastikan user punya keluarga.
    */
    Route::prefix('transactions')->middleware('has-family')->group(function () {
        // GET    /api/v1/transactions — List (filter/search/sort/paginate)
        Route::get('/', [TransactionController::class, 'index']);

        // POST   /api/v1/transactions — Buat transaksi (admin/member only)
        Route::post('/', [TransactionController::class, 'store'])
            ->middleware('family-role:admin,member');

        // POST   /api/v1/transactions/bulk — Buat banyak transaksi sekaligus
        Route::post('bulk', [TransactionController::class, 'bulkStore'])
            ->middleware('family-role:admin,member');

        // GET    /api/v1/transactions/{id} — Detail transaksi
        Route::get('{id}', [TransactionController::class, 'show']);

        // PUT    /api/v1/transactions/{id} — Update transaksi (admin/member only)
        Route::put('{id}', [TransactionController::class, 'update'])
            ->middleware('family-role:admin,member');

        // DELETE /api/v1/transactions/{id} — Soft delete (admin/member only)
        Route::delete('{id}', [TransactionController::class, 'destroy'])
            ->middleware('family-role:admin,member');

        // PATCH  /api/v1/transactions/{id}/restore — Restore dari trash
        Route::patch('{id}/restore', [TransactionController::class, 'restore'])
            ->middleware('family-role:admin,member');

        // DELETE /api/v1/transactions/{id}/force — Hapus permanen (admin only)
        Route::delete('{id}/force', [TransactionController::class, 'forceDelete'])
            ->middleware('family-role:admin');

        /*
        |------------------------------------------------------------------
        | Transaction Attachments — Upload/download bukti transaksi
        |------------------------------------------------------------------
        */
        // POST   /api/v1/transactions/{id}/attachments — Upload lampiran
        // throttle:upload = 30 req/menit per user (batasi bandwidth upload)
        Route::post('{id}/attachments', [TransactionAttachmentController::class, 'store'])
            ->middleware(['family-role:admin,member', 'throttle:upload']);

        // GET    /api/v1/transactions/{id}/attachments/{attachmentId} — Download
        Route::get('{id}/attachments/{attachmentId}', [TransactionAttachmentController::class, 'download']);

        // DELETE /api/v1/transactions/{id}/attachments/{attachmentId} — Hapus
        Route::delete('{id}/attachments/{attachmentId}', [TransactionAttachmentController::class, 'destroy'])
            ->middleware('family-role:admin,member');
    });

    /*
    |----------------------------------------------------------------------
    | Transfers — Pindah uang antar wallet (Fase 11)
    |----------------------------------------------------------------------
    | Memindahkan uang dari wallet asal ke wallet tujuan.
    | Dicatat sebagai 2 transaksi berpasangan (transfer_out + transfer_in)
    | yang dihubungkan lewat `transfer_group_id`.
    | Hanya admin & member yang bisa transfer — viewer tidak.
    */
    Route::prefix('transfers')->middleware(['has-family', 'family-role:admin,member'])->group(function () {
        // POST   /api/v1/transfers — Buat transfer baru
        Route::post('/', [TransferController::class, 'store']);

        // GET    /api/v1/transfers/{groupId} — Detail pasangan transfer
        Route::get('{groupId}', [TransferController::class, 'show']);

        // PATCH  /api/v1/transfers/{groupId} — Edit transfer (update kedua sisi)
        Route::patch('{groupId}', [TransferController::class, 'update']);

        // DELETE /api/v1/transfers/{groupId} — Hapus transfer (cascade 2 sisi)
        Route::delete('{groupId}', [TransferController::class, 'destroy']);
    });

    /*
    |----------------------------------------------------------------------
    | Tags — Label fleksibel untuk transaksi
    |----------------------------------------------------------------------
    | Semua anggota bisa create & lihat. Update & delete hanya admin.
    */
    Route::prefix('tags')->middleware('has-family')->group(function () {
        // GET    /api/v1/tags — List semua tag + jumlah transaksi
        Route::get('/', [TagController::class, 'index']);

        // POST   /api/v1/tags — Buat tag baru
        Route::post('/', [TagController::class, 'store'])
            ->middleware('family-role:admin,member');

        // GET    /api/v1/tags/{id} — Detail tag
        Route::get('{id}', [TagController::class, 'show']);

        // PUT    /api/v1/tags/{id} — Update tag (admin only)
        Route::put('{id}', [TagController::class, 'update'])
            ->middleware('family-role:admin');

        // DELETE /api/v1/tags/{id} — Hapus tag (admin only)
        Route::delete('{id}', [TagController::class, 'destroy'])
            ->middleware('family-role:admin');
    });

    /*
    |----------------------------------------------------------------------
    | Recurring Transactions — Transaksi Berulang
    |----------------------------------------------------------------------
    | Template transaksi yang dieksekusi otomatis oleh scheduler.
    | CRUD + toggle (pause/resume) + execute (jalankan manual).
    | Hanya admin yang bisa membuat, update, hapus, toggle, dan execute.
    */
    Route::prefix('recurring-transactions')->middleware('has-family')->group(function () {
        // GET    /api/v1/recurring-transactions — List semua recurring
        Route::get('/', [RecurringTransactionController::class, 'index']);

        // POST   /api/v1/recurring-transactions — Buat recurring baru (Admin only)
        Route::post('/', [RecurringTransactionController::class, 'store'])
            ->middleware('family-role:admin');

        // GET    /api/v1/recurring-transactions/{id} — Detail recurring
        Route::get('{id}', [RecurringTransactionController::class, 'show']);

        // PUT    /api/v1/recurring-transactions/{id} — Update (Admin only)
        Route::put('{id}', [RecurringTransactionController::class, 'update'])
            ->middleware('family-role:admin');

        // DELETE /api/v1/recurring-transactions/{id} — Hapus (Admin only)
        Route::delete('{id}', [RecurringTransactionController::class, 'destroy'])
            ->middleware('family-role:admin');

        // PATCH  /api/v1/recurring-transactions/{id}/toggle — Pause/resume (Admin only)
        Route::patch('{id}/toggle', [RecurringTransactionController::class, 'toggle'])
            ->middleware('family-role:admin');

        // POST   /api/v1/recurring-transactions/{id}/execute — Eksekusi manual (Admin only)
        Route::post('{id}/execute', [RecurringTransactionController::class, 'execute'])
            ->middleware('family-role:admin');
    });

    /*
    |----------------------------------------------------------------------
    | Bill Reminders — Pengingat Tagihan
    |----------------------------------------------------------------------
    | Pengingat tagihan rutin bulanan. Berbeda dari recurring:
    | recurring auto-buat transaksi, bill reminder hanya kirim notifikasi.
    | Hanya admin yang bisa CRUD dan toggle.
    */
    Route::prefix('bill-reminders')->middleware('has-family')->group(function () {
        // GET    /api/v1/bill-reminders — List semua reminder
        Route::get('/', [BillReminderController::class, 'index']);

        // POST   /api/v1/bill-reminders — Buat reminder baru (Admin only)
        Route::post('/', [BillReminderController::class, 'store'])
            ->middleware('family-role:admin');

        // GET    /api/v1/bill-reminders/{id} — Detail reminder
        Route::get('{id}', [BillReminderController::class, 'show']);

        // PUT    /api/v1/bill-reminders/{id} — Update (Admin only)
        Route::put('{id}', [BillReminderController::class, 'update'])
            ->middleware('family-role:admin');

        // DELETE /api/v1/bill-reminders/{id} — Hapus (Admin only)
        Route::delete('{id}', [BillReminderController::class, 'destroy'])
            ->middleware('family-role:admin');

        // PATCH  /api/v1/bill-reminders/{id}/toggle — Aktif/nonaktif (Admin only)
        Route::patch('{id}/toggle', [BillReminderController::class, 'toggle'])
            ->middleware('family-role:admin');
    });

    // Dashboard
    // GET    /api/v1/dashboard/summary
    // GET    /api/v1/dashboard/expense-by-wallet
    // GET    /api/v1/dashboard/monthly-trend
    // GET    /api/v1/dashboard/widgets
    // PUT    /api/v1/dashboard/widgets

    // Reports
    // GET    /api/v1/reports/recap
    // GET    /api/v1/reports/comparison
    // GET    /api/v1/reports/export/csv
    // GET    /api/v1/reports/export/pdf

    // Activity Logs
    // GET  /api/v1/activity-logs

    // Notifications
    // GET   /api/v1/notifications
    // PATCH /api/v1/notifications/{id}/read
    // PATCH /api/v1/notifications/read-all
});
