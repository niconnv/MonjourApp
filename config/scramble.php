<?php

/**
 * ==========================================================================
 * Scramble - Auto-Generated API Documentation
 * ==========================================================================
 *
 * Scramble secara OTOMATIS membuat dokumentasi API dari code kamu.
 * Dia membaca: routes, controller, validation rules, dan response.
 *
 * CARA AKSES DOKUMENTASI:
 * - UI interaktif : http://localhost:8000/docs/api
 * - OpenAPI JSON  : http://localhost:8000/docs/api.json
 *
 * KEUNGGULAN SCRAMBLE vs SWAGGER:
 * - Tidak perlu tulis annotation/@OA\xxx di controller
 * - Otomatis detect dari $request->validate([...])
 * - Otomatis detect return type dari response()->json([...])
 * - Code tetap bersih tanpa komentar dokumentasi khusus
 */

use Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess;

return [
    /*
     * Path API yang akan di-dokumentasikan.
     * Semua route yang dimulai dengan path ini akan masuk ke dokumentasi.
     */
    'api_path' => 'api',

    /*
     * Domain API. Null = menggunakan domain aplikasi.
     */
    'api_domain' => null,

    /*
     * Path untuk export OpenAPI specification (JSON).
     */
    'export_path' => 'api.json',

    'info' => [
        /*
         * Versi API kamu. Update ini setiap kali ada perubahan besar.
         * Semantic versioning: MAJOR.MINOR.PATCH
         */
        'version' => env('API_VERSION', '1.0.0'),

        /*
         * Deskripsi yang ditampilkan di halaman utama dokumentasi.
         * Mendukung format Markdown.
         */
        'description' => <<<'MARKDOWN'
## Laravel API dengan JWT Authentication

API ini menggunakan **JWT (JSON Web Token)** untuk autentikasi.

### Cara Menggunakan

1. **Register** atau **Login** untuk mendapatkan `access_token`
2. Klik tombol **Authorize** (ikon gembok) di atas
3. Masukkan: `Bearer <access_token_kamu>`
4. Sekarang kamu bisa mengakses endpoint yang dilindungi

### Contoh Header
```
Authorization: Bearer eyJhbGciOiJIUzI1NiIs...
```

### Token Info
- Token berlaku selama **60 menit**
- Gunakan endpoint **refresh** untuk memperpanjang token
- Setelah **logout**, token tidak bisa dipakai lagi
MARKDOWN,
    ],

    /*
     * Kustomisasi UI dokumentasi (Stoplight Elements)
     */
    'ui' => [
        'title' => 'Laravel API Documentation',
        'theme' => 'light',

        // hide_try_it = false → User bisa langsung test API dari browser!
        // Fitur "Try It" memungkinkan kirim request tanpa Postman
        'hide_try_it' => false,

        'hide_schemas' => false,
        'logo' => '',
        'try_it_credentials_policy' => 'include',

        // 'responsive' = layout yang menyesuaikan ukuran layar
        'layout' => 'responsive',
    ],

    'servers' => null,

    'enum_cases_description_strategy' => 'description',
    'enum_cases_names_strategy' => false,
    'flatten_deep_query_parameters' => true,

    /*
     * Middleware untuk halaman dokumentasi.
     * Di production, RestrictedDocsAccess membatasi akses hanya untuk user tertentu.
     * Di local/development, dokumentasi bisa diakses siapa saja.
     */
    'middleware' => [
        'web',
        RestrictedDocsAccess::class,
    ],

    'extensions' => [],
];
