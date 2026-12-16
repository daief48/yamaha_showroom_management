<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/** Dedicated staff/admin portal login, separate from the customer login. */
class LoginController extends Controller
{
    public function create(): View|RedirectResponse
    {
        $user = Auth::user();

        // An admin who is already signed in skips straight to the dashboard.
        if ($user && $user->isAdmin()) {
            return redirect()->to(Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin'));
        }

        // A lingering customer session must not block the staff sign-in page:
        // show the form anyway so staff credentials can be entered.
        return view('admin.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        /** @var User $user */
        $user = Auth::user();

        // Customers may not use the staff portal — bounce them to the customer login.
        if (! $user->isAdmin()) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('status', 'That is a customer account. Please sign in here.');
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        AuditLogger::log('login', $user, [], $user->id);

        return redirect()->to($this->safeIntended($request));
    }

    /**
     * Resolve where to send a freshly authenticated admin. A stale "intended" URL
     * (e.g. a customer page the browser hit as a guest before coming here) must never
     * pull staff onto the customer side, so only intended URLs inside /admin are honoured;
     * everything else falls back to the dashboard.
     */
    private function safeIntended(Request $request): string
    {
        $fallback = Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin');
        $intended = $request->session()->pull('url.intended');

        if (is_string($intended) && $intended !== '') {
            $path = parse_url($intended, PHP_URL_PATH) ?: '';
            if (preg_match('#^/admin(/|$)#', $path) && ! str_starts_with($path, '/admin/login')) {
                return $intended;
            }
        }

        return $fallback;
    }
}
