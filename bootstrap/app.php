<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureCashAdvanceApprover;
use App\Http\Middleware\EnsureModuleAccess;
use App\Http\Middleware\EnsureOnboarded;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\TrackPageView;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        // One route, for the mobile shell's pre-session launch probe. Kept out
        // of the web file so it carries no session or CSRF middleware.
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /**
         * Behind the VPS's nginx the app receives plain HTTP, so without this
         * Laravel generates http:// asset URLs on an https:// page and the
         * browser blocks every stylesheet and script as mixed content -- a
         * blank page that still answers 200.
         *
         * Private ranges only, never '*': the loopback proxy and the Docker
         * bridge are trustworthy, but trusting everything would let any client
         * spoof X-Forwarded-For and X-Forwarded-Proto.
         */
        $middleware->trustProxies(at: [
            '127.0.0.1',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
        ]);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'cash-advance-approver' => EnsureCashAdvanceApprover::class,
            'module' => EnsureModuleAccess::class,
            'onboarded' => EnsureOnboarded::class,
            'track.pageview' => TrackPageView::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
