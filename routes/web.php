<?php

/**
 * ==========================================================================
 * WEB ROUTES — SPA Catch-All
 * ==========================================================================
 *
 * Karena MonjourApp menggunakan Vue SPA (Single Page Application),
 * semua URL yang bukan /api/* akan diarahkan ke satu file Blade: spa.blade.php.
 * Vue Router yang akan menghandle routing di sisi client.
 *
 * ALUR:
 * 1. User buka URL apapun (/, /login, /dashboard, /wallets, dll)
 * 2. Laravel serve spa.blade.php (berisi <div id="app">)
 * 3. Vue Router mencocokkan URL dengan komponen Vue yang sesuai
 * 4. Komponen Vue ditampilkan tanpa page reload
 *
 * KENAPA CATCH-ALL?
 * Di SPA, routing terjadi di browser (client-side), bukan di server.
 * Tanpa catch-all, jika user refresh halaman di /dashboard,
 * Laravel akan return 404 karena tidak ada rute /dashboard di server.
 * Dengan catch-all, Laravel selalu return spa.blade.php,
 * dan Vue Router yang akan menampilkan halaman yang benar.
 *
 * PENTING:
 * Rute API (/api/* dan /api/v1/*) tetap ditangani Laravel secara normal
 * karena API routes didaftarkan SEBELUM catch-all ini di bootstrap/app.php.
 */

use Illuminate\Support\Facades\Route;

Route::get('/{any}', function () {
    return view('spa');
})->where('any', '^(?!api/).*$');
