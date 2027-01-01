<?php

use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsCustomer;
use App\Http\Middleware\UseAdminGuard;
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
            'admin.guard' => UseAdminGuard::class,
            'customer' => EnsureUserIsCustomer::class,
            'permission' => CheckPermission::class,
        ]);
        // Payment gateway callbacks are POSTed cross-site by SSLCommerz (verified server-side).
        $middleware->validateCsrfTokens(except: ['payment/success', 'payment/fail', 'payment/cancel', 'payment/ipn']);
        // Unauthenticated users go to login; already-authenticated users hitting guest pages go home.
        // Guests reaching the admin area are sent to the dedicated staff portal.
        $middleware->redirectGuestsTo(function ($request) {
            if ($request->is('admin') || $request->is('admin/*')) {
                return route('admin.login');
            }

            return route('login');
        });
        $middleware->redirectUsersTo(function ($request) {
            $user = $request->user();
            if ($user?->isAdmin() && Route::has('admin.dashboard')) {
                return route('admin.dashboard');
            }

            return Route::has('customer.dashboard') ? route('customer.dashboard') : '/';
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (\Throwable $e) {
            $req = request();
            if ($req->is('admin/settings') || $req->is('admin/settings/*')) {
                $dump = date('Y-m-d H:i:s') . "\n"
                    . get_class($e) . ': ' . $e->getMessage() . "\n"
                    . $e->getFile() . ':' . $e->getLine() . "\n"
                    . implode("\n", array_slice(explode("\n", $e->getTraceAsString()), 0, 15)) . "\n"
                    . 'POST keys: ' . implode(',', array_keys($req->all())) . "\n"
                    . 'FILES keys: ' . implode(',', array_keys($req->allFiles())) . "\n"
                    . str_repeat('-', 60) . "\n";
                @file_put_contents(public_path('settings-error.log'), $dump, FILE_APPEND);
            }
        });
    })->create();
