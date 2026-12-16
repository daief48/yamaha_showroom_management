<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias `admin.guard`: make the dedicated `admin` guard the default for the rest of the
 * request. Placed first on every admin route (and the admin login routes) so that
 * `auth()`, `$request->user()`, policies and views in the admin area all resolve the
 * admin session — completely independent of the customer `web` session.
 */
class UseAdminGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        Auth::shouldUse('admin');

        return $next($request);
    }
}
