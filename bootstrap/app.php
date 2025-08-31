<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Opsional: alias middleware untuk cek "abilities" token Sanctum
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // apiPrefix: 'api', // default sudah "api"; ubah jika ingin
    )
    ->withMiddleware(function (Middleware $middleware) {
        /**
         * Default (Bearer Token / auth:sanctum)
         * Tidak perlu menambahkan EnsureFrontendRequestsAreStateful.
         * Route yang dilindungi cukup diberi ->middleware('auth:sanctum').
         */

        // Opsional: limit rate untuk API
        // $middleware->api(append: ['throttle:api']);

        // Opsional: alias untuk mengecek abilities token Sanctum di route
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability'   => CheckForAnyAbility::class,
        ]);

        /**
         * Jika suatu saat Anda ingin SPA cookie-based auth (stateful):
         * Aktifkan baris di bawah ini — ini setara dengan menambahkan
         * EnsureFrontendRequestsAreStateful dkk ke grup "api".
         */
        // $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Custom exception handling (opsional)
    })
    ->create();
