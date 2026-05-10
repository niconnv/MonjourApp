<?php

namespace App\Providers;

use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\SecurityScheme;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/**
 * ==========================================================================
 * AppServiceProvider - Provider Utama Aplikasi
 * ==========================================================================
 *
 * Service Provider adalah tempat untuk "mendaftarkan" atau "mengkonfigurasi"
 * fitur-fitur aplikasi saat Laravel pertama kali dijalankan (boot).
 *
 * KONSEP SERVICE PROVIDER:
 * - register() = mendaftarkan binding ke service container (jarang dipakai langsung)
 * - boot()     = dijalankan SETELAH semua provider terdaftar
 *               Cocok untuk konfigurasi yang butuh service lain sudah siap
 *
 * Di sini kita mengkonfigurasi:
 * 1. Scramble API Documentation - menambahkan JWT Bearer token security scheme
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * Method ini dijalankan setelah semua service provider terdaftar.
     * Cocok untuk konfigurasi yang membutuhkan fitur lain sudah siap.
     */
    public function boot(): void
    {
        // Konfigurasi Scramble: tambahkan JWT Bearer Authentication ke dokumentasi API
        // afterOpenApiGenerated() dipanggil setelah Scramble selesai membuat OpenAPI spec
        // Di sini kita menambahkan security scheme "Bearer JWT"
        // Ini membuat tombol "Authorize" muncul di UI dokumentasi
        // sehingga user bisa memasukkan JWT token dan langsung test endpoint protected
        Scramble::afterOpenApiGenerated(function (OpenApi $openApi) {
            $openApi->secure(
                SecurityScheme::http('bearer', 'JWT')
            );
        });

        // ==================== RATE LIMITERS (Fase 10) ====================
        //
        // Rate limiter mencegah abuse API dengan membatasi jumlah request per menit.
        // Dipakai dengan middleware 'throttle:<nama>' di route.
        //
        // KUNCI RATE LIMIT:
        // - User login (sudah ada token)  → dibatasi per user ID
        // - User belum login              → dibatasi per IP
        //
        // Mengapa ini penting?
        // - Anti brute-force login (percobaan password berulang-ulang)
        // - Anti scraping data keluarga
        // - Mencegah server overload dari client yang buggy

        // Rate limiter untuk login/register — sangat ketat (anti brute-force)
        // 5 request per menit per IP. Cocok untuk endpoint publik yang sensitif.
        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Rate limiter umum untuk API yang butuh login
        // 60 request per menit per user. Cukup longgar untuk pemakaian normal,
        // tapi tetap membatasi client yang nge-spam request.
        RateLimiter::for('api', function (Request $request) {
            $key = $request->user()?->id ?: $request->ip();
            return Limit::perMinute(60)->by($key);
        });

        // Rate limiter untuk endpoint berat (export CSV/PDF)
        // 10 request per menit per user. Export PDF/CSV butuh CPU & memori
        // lebih besar dari endpoint biasa, jadi kita batasi lebih ketat
        // supaya satu user tidak bisa bikin server kewalahan.
        RateLimiter::for('export', function (Request $request) {
            $key = $request->user()?->id ?: $request->ip();
            return Limit::perMinute(10)->by($key);
        });

        // Rate limiter untuk upload file (avatar & attachment transaksi)
        // 30 request per menit per user. Upload menghabiskan bandwidth &
        // storage, tapi user normal bisa saja upload beberapa lampiran
        // sekaligus saat input banyak transaksi — jadi batas tidak terlalu ketat.
        RateLimiter::for('upload', function (Request $request) {
            $key = $request->user()?->id ?: $request->ip();
            return Limit::perMinute(30)->by($key);
        });
    }
}
