<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Alias `admin`: allow only authenticated, active, non-customer users on the dedicated admin guard. */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // The admin area runs entirely on its own `admin` guard, independent of the customer
        // `web` session. Make it the default for the rest of the request so controllers,
        // policies and views all resolve the admin user (never a customer).
        Auth::shouldUse('admin');
        $user = Auth::guard('admin')->user();

        if (! $user) {
            return redirect()->guest(route('admin.login'));
        }
        abort_unless($user->is_active && $user->isAdmin(), 403, 'You do not have access to the admin area.');

        return $next($request);
    }
}
