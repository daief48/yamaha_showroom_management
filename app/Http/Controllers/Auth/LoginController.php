<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        /** @var User $user */
        $user = Auth::user();

        // Staff accounts sign in through the dedicated admin portal, not here.
        if ($user->isAdmin()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')
                ->with('status', 'Staff members sign in through the admin portal.');
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();

        return redirect()->to($this->safeIntended($request, self::homeFor($user)));
    }

    /**
     * Resolve where to send a freshly authenticated customer. A stale "intended" URL
     * pointing into the admin area must never apply to a customer sign-in, so those are
     * ignored in favour of the customer home.
     */
    private function safeIntended(Request $request, string $fallback): string
    {
        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && $intended !== '') {
            $path = parse_url($intended, PHP_URL_PATH) ?: '';
            if (! preg_match('#^/admin(/|$)#', $path)) {
                return $intended;
            }
        }

        return $fallback;
    }

    public function destroy(Request $request): RedirectResponse
    {
        // The customer (`web`) and staff (`admin`) sessions are independent guards; a logout
        // clears both and tears down the shared session, so neither side is left signed in.
        $wasAdmin = Auth::guard('admin')->check();

        Auth::guard('web')->logout();
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($wasAdmin && Route::has('admin.login') ? route('admin.login') : '/');
    }

    /** Post-login landing URL by role (route names are owned by other modules; falls back to '/'). */
    public static function homeFor(User $user): string
    {
        $name = $user->isAdmin() ? 'admin.dashboard' : 'customer.dashboard';

        return Route::has($name) ? route($name) : url('/');
    }
}
