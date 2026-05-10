<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdateDashboardWidgetsRequest;
use App\Models\UserDashboardWidget;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * ==========================================================================
 * DashboardWidgetController — Kustomisasi Widget Dashboard per User
 * ==========================================================================
 *
 * Setiap user bisa atur tampilan dashboard-nya:
 * - Urutan widget (position)
 * - Toggle tampil/sembunyi (is_visible)
 *
 * ENDPOINT:
 * - GET  /api/v1/dashboard-widgets  → ambil konfigurasi widget user
 * - PUT  /api/v1/dashboard-widgets  → bulk update semua widget
 *
 * LAZY INITIALIZATION:
 * Saat user pertama kali akses endpoint ini dan belum punya baris widget,
 * controller otomatis membuat 7 widget default (dari UserDashboardWidget::DEFAULT_WIDGETS).
 * Jadi tidak perlu di-seed saat register — hemat operasi DB kalau user tidak
 * pernah kustomisasi dashboard.
 *
 * @tags Dashboard Widgets
 */
class DashboardWidgetController extends Controller
{
    /**
     * Ambil konfigurasi widget dashboard user.
     *
     * Jika user belum punya konfigurasi, otomatis buat default (7 widget).
     * Return diurutkan berdasarkan kolom `position` ascending.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $widgets = $this->getOrInitializeWidgets($user->id);

        return response()->json([
            'status' => 'success',
            'message' => __('Widgets loaded successfully.'),
            'data' => $widgets,
        ]);
    }

    /**
     * Bulk update konfigurasi widget.
     *
     * Client kirim seluruh array widget (urutan + is_visible).
     * Controller menyimpan per baris berdasarkan widget_type.
     *
     * Dibungkus DB::transaction agar konsisten: kalau 1 update gagal,
     * semua di-rollback.
     */
    public function update(UpdateDashboardWidgetsRequest $request): JsonResponse
    {
        $user = $request->user();
        $payload = $request->validated()['widgets'];

        DB::transaction(function () use ($user, $payload) {
            foreach ($payload as $item) {
                // updateOrCreate: kalau baris (user_id + widget_type) belum ada → buat,
                // kalau sudah ada → update field position & is_visible.
                UserDashboardWidget::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'widget_type' => $item['widget_type'],
                    ],
                    [
                        'position' => $item['position'],
                        'is_visible' => $item['is_visible'],
                    ],
                );
            }
        });

        // Ambil ulang data yang sudah fresh dari DB (sudah terurut)
        $widgets = UserDashboardWidget::where('user_id', $user->id)
            ->orderBy('position')
            ->get();

        return response()->json([
            'status' => 'success',
            'message' => __('Widgets updated successfully.'),
            'data' => $widgets,
        ]);
    }

    /**
     * Helper: ambil widget user. Jika kosong → buat default 7 widget.
     *
     * Return: Collection<UserDashboardWidget> terurut berdasarkan position.
     */
    private function getOrInitializeWidgets(string $userId)
    {
        $widgets = UserDashboardWidget::where('user_id', $userId)
            ->orderBy('position')
            ->get();

        if ($widgets->isEmpty()) {
            // Insert default widgets sekaligus (lebih efisien dari 7x create)
            $now = now();
            $rows = array_map(function ($w) use ($userId, $now) {
                return array_merge($w, [
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'user_id' => $userId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }, UserDashboardWidget::DEFAULT_WIDGETS);

            UserDashboardWidget::insert($rows);

            $widgets = UserDashboardWidget::where('user_id', $userId)
                ->orderBy('position')
                ->get();
        }

        return $widgets;
    }
}
