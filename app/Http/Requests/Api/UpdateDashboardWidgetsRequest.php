<?php

namespace App\Http\Requests\Api;

use App\Models\UserDashboardWidget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * ==========================================================================
 * UpdateDashboardWidgetsRequest — Validasi Kustomisasi Widget Dashboard
 * ==========================================================================
 *
 * User kirim array widget lengkap (bulk update). Format:
 * {
 *   "widgets": [
 *     { "widget_type": "summary_cards", "position": 1, "is_visible": true },
 *     { "widget_type": "pie_chart",     "position": 2, "is_visible": false },
 *     ...
 *   ]
 * }
 *
 * Kenapa bulk (tidak per-widget)?
 * - Urutan (position) saling berhubungan; update 1 widget berarti posisi lain bergeser.
 * - Lebih simpel di FE: 1 request menyimpan seluruh konfigurasi dashboard.
 */
class UpdateDashboardWidgetsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Daftar widget_type valid diambil dari konstanta DEFAULT_WIDGETS
        $allowedTypes = array_column(UserDashboardWidget::DEFAULT_WIDGETS, 'widget_type');

        return [
            'widgets' => ['required', 'array', 'min:1'],
            'widgets.*.widget_type' => ['required', 'string', Rule::in($allowedTypes)],
            'widgets.*.position' => ['required', 'integer', 'min:1'],
            'widgets.*.is_visible' => ['required', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'widgets.required' => 'Daftar widget wajib dikirim.',
            'widgets.array' => 'Field widgets harus berupa array.',
            'widgets.*.widget_type.in' => 'Tipe widget tidak dikenali.',
            'widgets.*.position.integer' => 'Posisi widget harus berupa angka.',
            'widgets.*.is_visible.boolean' => 'Field is_visible harus true/false.',
        ];
    }
}
