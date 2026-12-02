<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureDeviceCookie;
use App\Http\Middleware\EnsureGoogleFlowPassed;
use App\Http\Middleware\EnsureHasAccess;
use App\Http\Middleware\EnsureNotDisabled;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\VerifyTurnstile;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'device.cookie' => EnsureDeviceCookie::class,
            'turnstile.verify' => VerifyTurnstile::class,
            'google.flow' => EnsureGoogleFlowPassed::class,
            'not.disabled' => EnsureNotDisabled::class,
            'has.access' => EnsureHasAccess::class,
            'admin' => EnsureAdmin::class,
        ]);

        // Apply device cookie middleware globally to web routes
        $middleware->web(append: [
            EnsureDeviceCookie::class,
            SetLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();