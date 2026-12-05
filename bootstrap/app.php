<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\KeepAccountSettingsFromCoaches;
use App\Http\Middleware\RecordActivity;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\ThrottleAccountForms;
use App\Operations\Alerts;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Every page and Livewire request gets the broad "web" limit; the account forms a tighter one.
        $middleware->web(append: [ThrottleRequests::using('web'), ThrottleAccountForms::class, SetLocale::class, RecordActivity::class, KeepAccountSettingsFromCoaches::class]);
        // "verified" lets a coach work in a candidate account the workspace made.
        $middleware->alias(['verified' => EnsureEmailIsVerified::class]);
        // Stripe's webhooks are checked by their signature instead.
        $middleware->validateCsrfTokens(except: ['stripe/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Each error is logged as before, and the team gets an email (see App\Operations\Alerts).
        $exceptions->report(fn (Throwable $e) => Alerts::exception($e));
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
