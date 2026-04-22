<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        /*
        |--------------------------------------------------------------------------
        | API Middleware (Custom for Laravel 11)
        |--------------------------------------------------------------------------
        |
        | Middleware ini berjalan untuk semua routes API.
        | Sanctum stateful dibiarkan aktif untuk API yang membutuhkan auth login.
        | Nantinya untuk contact form, kita override per-route agar stateless.
        |
        */
        $middleware->api(prepend: [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Aliases (Route middleware groups)
        |--------------------------------------------------------------------------
        */
        $middleware->alias([
            'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | CSRF Protection (Web Only)
        |--------------------------------------------------------------------------
        |
        | API tidak akan terkena CSRF kecuali dianggap stateful.
        | Kita menambahkan pengecualian seperti Stripe atau custom lainnya.
        |
        */
        $middleware->validateCsrfTokens(except: [
            'stripe/*',
            'api/contact/send',
            // Bisa tambahkan route web POST lain di sini
        ]);

        /*
        |--------------------------------------------------------------------------
        | CORS Handling
        |--------------------------------------------------------------------------
        */
        $middleware->use([
            \Illuminate\Http\Middleware\HandleCors::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->create();
