<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Alias `permission:slug[,slug2]` — user needs ANY of the listed permissions (super admin bypasses). */
class CheckPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->guest(route('login'));
        }
        foreach ($permissions as $p) {
            if ($user->hasPermission($p)) {
                return $next($request);
            }
        }
        abort(403, 'You do not have permission to perform this action.');
    }
}
