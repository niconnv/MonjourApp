<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php', // Mendaftarkan route API lama (prefix: /api)
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Mendaftarkan route API v1 MonjourApp (prefix: /api/v1)
            // File: routes/api_v1.php
            // Semua rute di dalamnya otomatis mendapat prefix /api/v1
            Route::prefix('api/v1')
                ->middleware('api')
                ->group(base_path('routes/api_v1.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Daftarkan middleware alias agar bisa dipakai di route
        // Contoh: Route::middleware('has-family') atau Route::middleware('family-role:admin')
        $middleware->alias([
            'has-family' => \App\Http\Middleware\EnsureHasFamily::class,
            'family-role' => \App\Http\Middleware\EnsureFamilyRole::class,
            // Terapkan locale & timezone dari kolom users ke runtime (Fase 9)
            'user-prefs' => \App\Http\Middleware\ApplyUserPreferences::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Pastikan request API yang gagal autentikasi mendapat response JSON
        // Tanpa ini, Laravel akan redirect ke halaman login (HTML) yang tidak berguna untuk API
        $exceptions->renderable(function (\Illuminate\Auth\AuthenticationException $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('Token is invalid or has expired. Please login again.'),
                ], 401);
            }
        });

        // Handle validasi error untuk API agar format konsisten
        $exceptions->renderable(function (\Illuminate\Validation\ValidationException $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('Validation failed'),
                    'errors' => $e->errors(),
                ], 422);
            }
        });
    })->create();
