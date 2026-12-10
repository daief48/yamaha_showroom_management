<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\System\RoleRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    public const SYSTEM = ['super_admin', 'manager', 'sales', 'workshop', 'content', 'customer'];

    public function index()
    {
        return view('admin.roles.index', ['roles' => Role::withCount(['users', 'permissions'])->orderBy('id')->get(), 'system' => self::SYSTEM]);
    }

    public function create()
    {
        return view('admin.roles.form', ['role' => new Role, 'groups' => $this->groups(), 'granted' => [], 'system' => self::SYSTEM]);
    }

    public function store(RoleRequest $request)
    {
        $role = DB::transaction(function () use ($request) {
            $slug = Str::slug($request->name, '_');
            $base = $slug ?: 'role';
            $slug = $base;
            for ($i = 2; Role::where('slug', $slug)->exists(); $i++) {
                $slug = $base.'_'.$i;
            }
            $role = Role::create(['name' => $request->name, 'slug' => $slug, 'description' => $request->description]);
            $role->permissions()->sync($this->allowedPermissionIds($request));

            return $role;
        });
        AuditLogger::log('role.created', $role, ['permissions' => $role->permissions()->pluck('slug')->all()]);

        return redirect()->route('admin.roles.index')->with('success', 'Role created.');
    }

    public function edit(Role $role)
    {
        return view('admin.roles.form', ['role' => $role, 'groups' => $this->groups(), 'granted' => $role->permissions()->pluck('permissions.id')->all(), 'system' => self::SYSTEM]);
    }

    public function update(RoleRequest $request, Role $role)
    {
        if ($role->slug === 'super_admin' && ! $request->user()->isSuperAdmin()) {
            return back()->with('error', 'Only a super admin can edit the super admin role.');
        }
        $before = $role->permissions()->pluck('slug')->all();
        DB::transaction(function () use ($request, $role) {
            $role->update(['name' => $request->name, 'description' => $request->description]);
            if ($role->slug !== 'super_admin') { // super admin implicitly holds everything
                $incoming = $this->allowedPermissionIds($request);
                // Non-super admins cannot add/remove permissions they do not hold themselves.
                if (! $request->user()->isSuperAdmin()) {
                    $mine = $this->heldIds($request);
                    $current = $role->permissions()->pluck('permissions.id')->all();
                    $incoming = array_values(array_unique(array_merge($incoming, array_diff($current, $mine))));
                }
                $role->permissions()->sync($incoming);
            }
        });
        $after = $role->permissions()->pluck('slug')->all();
        AuditLogger::log('role.updated', $role, ['permissions' => ['old' => $before, 'new' => $after]]);

        return redirect()->route('admin.roles.index')->with('success', 'Role saved.');
    }

    public function destroy(Role $role)
    {
        if (in_array($role->slug, self::SYSTEM, true)) {
            return back()->with('error', 'System roles cannot be deleted.');
        }
        if ($role->users()->exists()) {
            return back()->with('error', 'Reassign this role\'s users before deleting it.');
        }
        $role->permissions()->detach();
        $role->delete();
        AuditLogger::log('role.deleted', $role);

        return redirect()->route('admin.roles.index')->with('success', 'Role deleted.');
    }

    private function groups()
    {
        return Permission::orderBy('group')->orderBy('name')->get()->groupBy(fn ($p) => $p->group ?: 'General');
    }

    private function heldIds($request): array
    {
        return Permission::all()->filter(fn ($p) => $request->user()->hasPermission($p->slug))->pluck('id')->all();
    }

    private function allowedPermissionIds($request): array
    {
        $ids = array_map('intval', $request->input('permissions', []));
        if (! $request->user()->isSuperAdmin()) {
            $ids = array_values(array_intersect($ids, $this->heldIds($request)));
        }

        return $ids;
    }
}
