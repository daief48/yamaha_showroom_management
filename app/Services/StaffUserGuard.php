<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;

/** Self-protection and escalation rules for staff user management. Returns an error message or null. */
class StaffUserGuard
{
    public static function lastSuperAdmin(User $target): bool
    {
        return $target->isSuperAdmin()
            && User::query()->whereHas('role', fn ($q) => $q->where('slug', 'super_admin'))->where('is_active', true)->where('id', '!=', $target->id)->doesntExist();
    }

    /** $action: update|delete|deactivate */
    public static function check(User $actor, User $target, string $action, ?Role $newRole = null, ?bool $newActive = null): ?string
    {
        if ($target->isSuperAdmin() && ! $actor->isSuperAdmin()) {
            return 'Only a super admin can modify a super admin account.';
        }
        if ($newRole && $newRole->slug === 'super_admin' && ! $actor->isSuperAdmin()) {
            return 'Only a super admin can grant the super admin role.';
        }
        $self = $actor->is($target);
        if ($action === 'delete') {
            if ($self) {
                return 'You cannot delete your own account.';
            }
            if (self::lastSuperAdmin($target)) {
                return 'The last super admin cannot be deleted.';
            }
        }
        if ($action === 'deactivate') {
            if ($self) {
                return 'You cannot deactivate your own account.';
            }
            if (self::lastSuperAdmin($target)) {
                return 'The last super admin cannot be deactivated.';
            }
        }
        if ($action === 'update') {
            if ($newRole && $newRole->id !== $target->role_id) {
                if ($self) {
                    return 'You cannot change your own role.';
                }
                if (self::lastSuperAdmin($target)) {
                    return 'The last super admin cannot be demoted.';
                }
            }
            if ($newActive === false && $target->is_active) {
                return self::check($actor, $target, 'deactivate');
            }
        }

        return null;
    }
}
