<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * ==========================================================================
 * Middleware: ApplyUserPreferences
 * ==========================================================================
 *
 * Menerapkan preferensi user ke runtime aplikasi pada setiap request:
 * - locale   : bahasa (id / en) → memengaruhi hasil `__('...')` dan pesan validasi
 * - timezone : zona waktu → memengaruhi Carbon::now() & tampilan tanggal
 *
 * CARA KERJA:
 * 1. Middleware jalan SETELAH auth:api (jadi $request->user() sudah ada)
 * 2. Baca kolom `locale` & `timezone` dari model User
 * 3. Panggil App::setLocale() dan config(['app.timezone' => ...])
 * 4. Juga set PHP timezone via date_default_timezone_set() agar konsisten
 *
 * KENAPA PENTING?
 * - Tanpa middleware ini, response message selalu bahasa default (dari APP_LOCALE)
 * - Carbon akan pakai timezone UTC (default config/app.php) sehingga user di Jakarta
 *   melihat tanggal yang geser 7 jam.
 *
 * PEMAKAIAN:
 * Daftar di bootstrap/app.php dengan alias 'user-prefs', lalu pasang di route group
 * yang butuh auth:
 *   Route::middleware(['auth:api', 'user-prefs'])->group(...)
 *
 * UNTUK USER YANG BELUM LOGIN:
 * Middleware tidak melakukan apa-apa (pakai default Laravel).
 */
class ApplyUserPreferences
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            // Locale: hanya terapkan jika valid (id / en)
            if (in_array($user->locale, ['id', 'en'], true)) {
                App::setLocale($user->locale);
            }

            // Timezone: hanya terapkan jika valid (cegah error dari data rusak)
            if ($user->timezone && in_array($user->timezone, timezone_identifiers_list(), true)) {
                config(['app.timezone' => $user->timezone]);
                date_default_timezone_set($user->timezone);
            }
        }

        return $next($request);
    }
}
