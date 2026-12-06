<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Mendaftarkan alias middleware 'role' untuk pembatasan hak akses Owner & Admin
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

        // Webhook Midtrans menerima POST tanpa CSRF token
        $middleware->validateCsrfTokens(except: ['qris/callback']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
