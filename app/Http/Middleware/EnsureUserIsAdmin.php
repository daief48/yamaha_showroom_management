<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Alias `admin`: allow only authenticated, active, non-customer users. */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('login'));
        }
        abort_unless($user->is_active && $user->isAdmin(), 403, 'You do not have access to the admin area.');

        return $next($request);
    }
}
