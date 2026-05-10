<?php

/**
 * ==========================================================================
 * API ROUTES - Rute untuk REST API (JWT Authentication)
 * ==========================================================================
 *
 * Semua rute di file ini otomatis mendapat prefix /api
 * Jadi Route::post('auth/login') menjadi: POST /api/auth/login
 *
 * PERBEDAAN ROUTE WEB vs API:
 * ┌─────────────┬──────────────────────┬──────────────────────┐
 * │             │ WEB (routes/web.php) │ API (routes/api.php) │
 * ├─────────────┼──────────────────────┼──────────────────────┤
 * │ Auth        │ Session + Cookie     │ JWT Token            │
 * │ Response    │ HTML (Blade View)    │ JSON                 │
 * │ CSRF        │ Ya (wajib)           │ Tidak (pakai token)  │
 * │ State       │ Stateful (session)   │ Stateless (token)    │
 * │ Prefix      │ / (tanpa prefix)     │ /api                 │
 * │ Cocok untuk │ Browser              │ Mobile, SPA, API     │
 * └─────────────┴──────────────────────┴──────────────────────┘
 *
 * CARA TEST API:
 * Gunakan Postman, Insomnia, atau curl:
 *
 * 1. Register:
 *    POST http://localhost:8000/api/auth/register
 *    Body: { "name": "John", "email": "john@example.com", "password": "password123", "password_confirmation": "password123" }
 *
 * 2. Login:
 *    POST http://localhost:8000/api/auth/login
 *    Body: { "email": "john@example.com", "password": "password123" }
 *
 * 3. Get Profile (butuh token):
 *    GET http://localhost:8000/api/auth/me
 *    Header: Authorization: Bearer <token_dari_login>
 *
 * 4. Refresh Token:
 *    POST http://localhost:8000/api/auth/refresh
 *    Header: Authorization: Bearer <token_lama>
 *
 * 5. Logout:
 *    POST http://localhost:8000/api/auth/logout
 *    Header: Authorization: Bearer <token>
 */

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rute AUTH yang TIDAK butuh token (public)
|--------------------------------------------------------------------------
| Rute ini bisa diakses tanpa JWT token.
| Hanya register dan login yang bersifat public.
*/
Route::prefix('auth')->group(function () {
    // POST /api/auth/register - Daftar akun baru
    Route::post('register', [AuthController::class, 'register']);

    // POST /api/auth/login - Login dan dapatkan JWT token
    Route::post('login', [AuthController::class, 'login']);
});

/*
|--------------------------------------------------------------------------
| Rute AUTH yang BUTUH token (protected)
|--------------------------------------------------------------------------
| Middleware 'auth:api' memastikan setiap request harus menyertakan
| JWT token yang valid di header: Authorization: Bearer <token>
|
| Jika token tidak ada, invalid, atau kadaluarsa → response 401 Unauthorized
*/
Route::prefix('auth')->middleware('auth:api')->group(function () {
    // POST /api/auth/logout - Logout (invalidate token)
    Route::post('logout', [AuthController::class, 'logout']);

    // POST /api/auth/refresh - Perpanjang token yang hampir kadaluarsa
    Route::post('refresh', [AuthController::class, 'refresh']);

    // GET /api/auth/me - Dapatkan data user yang sedang login
    Route::get('me', [AuthController::class, 'me']);
});

/*
|--------------------------------------------------------------------------
| Contoh Rute API yang Dilindungi JWT
|--------------------------------------------------------------------------
| Semua rute resource API kamu bisa ditaruh di sini.
| Contoh di bawah ini menunjukkan cara melindungi endpoint dengan JWT.
|
| Kamu bisa menambahkan endpoint seperti:
| Route::apiResource('posts', PostController::class);
| Route::apiResource('products', ProductController::class);
*/
// Route::middleware('auth:api')->group(function () {
//     // Taruh rute API kamu di sini
// });
