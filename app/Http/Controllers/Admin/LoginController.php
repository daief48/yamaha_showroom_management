<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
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
            return redirect()->intended(Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin'));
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
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('status', 'That is a customer account. Please sign in here.');
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->saveQuietly();
        AuditLogger::log('login', $user, [], $user->id);

        $target = Route::has('admin.dashboard') ? route('admin.dashboard') : url('/admin');

        return redirect()->intended($target);
    }
}
