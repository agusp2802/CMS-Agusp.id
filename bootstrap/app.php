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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['admin' => \App\Http\Middleware\EnsureAdmin::class]);
        $middleware->web(prepend: [\App\Http\Middleware\CanonicalUrl::class], append: [\App\Http\Middleware\SecurityHeaders::class]);
        $middleware->redirectGuestsTo(fn ($request) => $request->is('admin', 'admin/*') ? route('admin.login') : route('customer.login'));
        $middleware->redirectUsersTo(fn ($request) => $request->is('admin', 'admin/*') ? route('admin.dashboard') : route('customer.account'));
        // Webhook Midtrans datang dari server Midtrans, tanpa token CSRF (diverifikasi via signature).
        $middleware->validateCsrfTokens(except: ['midtrans/notifikasi']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());
    })->create();
