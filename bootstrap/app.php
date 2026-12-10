<?php

use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'permission' => CheckPermission::class,
        ]);
        // Payment gateway callbacks are POSTed cross-site by SSLCommerz (verified server-side).
        $middleware->validateCsrfTokens(except: ['payment/success', 'payment/fail', 'payment/cancel', 'payment/ipn']);
        // Unauthenticated users go to login; already-authenticated users hitting guest pages go home.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(function ($request) {
            $user = $request->user();
            if ($user?->isAdmin() && Route::has('admin.dashboard')) {
                return route('admin.dashboard');
            }

            return Route::has('customer.dashboard') ? route('customer.dashboard') : '/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
