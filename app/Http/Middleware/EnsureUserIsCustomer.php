<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

/** Alias `customer`: keep staff/admins out of the customer self-service area. */
class EnsureUserIsCustomer
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('login'));
        }

        if ($user->isAdmin()) {
            return Route::has('admin.dashboard')
                ? redirect()->route('admin.dashboard')
                : redirect('/');
        }

        return $next($request);
    }
}
