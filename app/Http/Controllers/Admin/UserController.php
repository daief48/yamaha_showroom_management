<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\System\ResetPasswordRequest;
use App\Http\Requests\Admin\System\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\StaffUserGuard;
use Illuminate\Http\Request;

class UserController extends Controller
{
    private function roles()
    {
        return Role::where('slug', '!=', 'customer')->orderBy('name')->get()
            ->reject(fn ($r) => $r->slug === 'super_admin' && ! auth()->user()->isSuperAdmin());
    }

    public function index(Request $request)
    {
        $request->validate(['q' => 'nullable|string|max:100', 'role' => 'nullable|integer', 'status' => 'nullable|in:active,inactive']);
        $users = User::query()->with('role')->whereHas('role', fn ($q) => $q->where('slug', '!=', 'customer'))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('name', 'like', "%$s%")->orWhere('email', 'like', "%$s%")))
            ->when($request->role, fn ($q, $r) => $q->where('role_id', $r))
            ->when($request->status, fn ($q, $s) => $q->where('is_active', $s === 'active'))
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.users.index', ['users' => $users, 'roles' => Role::where('slug', '!=', 'customer')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true]), 'roles' => $this->roles()]);
    }

    public function store(UserRequest $request)
    {
        $role = Role::findOrFail($request->role_id);
        if ($err = StaffUserGuard::check($request->user(), new User, 'create', $role)) {
            return back()->withInput()->with('error', $err);
        }
        $user = User::create([
            'name' => $request->name, 'email' => $request->email, 'phone' => $request->phone,
            'role_id' => $role->id, 'password' => $request->password, 'is_active' => $request->boolean('is_active'),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        AuditLogger::log('user.created', $user, ['role' => $role->slug]);

        return redirect()->route('admin.users.index')->with('success', 'Staff user created.');
    }

    public function edit(User $user)
    {
        abort_if($user->isCustomer(), 404);

        return view('admin.users.form', ['user' => $user, 'roles' => $this->roles()]);
    }

    public function update(UserRequest $request, User $user)
    {
        abort_if($user->isCustomer(), 404);
        $role = Role::findOrFail($request->role_id);
        $active = $request->boolean('is_active');
        if ($err = StaffUserGuard::check($request->user(), $user, 'update', $role, $active)) {
            return back()->withInput()->with('error', $err);
        }
        $data = ['name' => $request->name, 'email' => $request->email, 'phone' => $request->phone, 'role_id' => $role->id, 'is_active' => $active];
        if ($request->filled('password')) {
            $data['password'] = $request->password;
        }
        $changes = collect($data)->except('password')->filter(fn ($v, $k) => (string) $user->{$k} !== (string) $v)->map(fn ($v, $k) => ['old' => $user->{$k}, 'new' => $v])->all();
        $user->update($data);
        AuditLogger::log('user.updated', $user, $changes);

        return redirect()->route('admin.users.index')->with('success', 'User updated.');
    }

    public function toggle(Request $request, User $user)
    {
        abort_if($user->isCustomer(), 404);
        if ($user->is_active && ($err = StaffUserGuard::check($request->user(), $user, 'deactivate'))) {
            return back()->with('error', $err);
        }
        if (! $user->is_active && $user->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            return back()->with('error', 'Only a super admin can modify a super admin account.');
        }
        $user->update(['is_active' => ! $user->is_active]);
        AuditLogger::log($user->is_active ? 'user.activated' : 'user.deactivated', $user);

        return back()->with('success', $user->is_active ? 'User activated.' : 'User deactivated.');
    }

    public function resetPassword(ResetPasswordRequest $request, User $user)
    {
        abort_if($user->isCustomer(), 404);
        if ($user->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            return back()->with('error', 'Only a super admin can modify a super admin account.');
        }
        $user->update(['password' => $request->password]);
        AuditLogger::log('user.password_reset', $user);

        return back()->with('success', 'Password reset.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($user->isCustomer(), 404);
        if ($err = StaffUserGuard::check($request->user(), $user, 'delete')) {
            return back()->with('error', $err);
        }
        $user->delete();
        AuditLogger::log('user.deleted', $user);

        return redirect()->route('admin.users.index')->with('success', 'User deleted.');
    }
}
