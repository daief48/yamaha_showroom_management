<?php

namespace App\Services;

use App\Jobs\SendNotificationEmail;
use App\Models\Notification;
use App\Models\User;

/**
 * In-app notifications (custom `notifications` table) + queued email (mail driver; log by default).
 *   NotificationService::user($user, 'order', 'Order confirmed', 'Body', '/orders/APX-1');
 *   NotificationService::admins('orders.manage', 'order', 'New order', 'Body', '/admin/orders/1');
 */
class NotificationService
{
    public static function user(User|int $user, string $type, string $title, ?string $body = null, ?string $url = null, array $data = [], bool $email = true): Notification
    {
        $user = $user instanceof User ? $user : User::findOrFail($user);
        $n = Notification::create(['user_id' => $user->id, 'type' => $type, 'title' => $title, 'body' => $body, 'url' => $url, 'data' => $data ?: null]);
        if ($email && $user->email) {
            SendNotificationEmail::dispatch($user->email, $title, (string) $body, $url);
        }

        return $n;
    }

    /** Notify every staff user holding $permission (super admins always included). */
    public static function admins(?string $permission, string $type, string $title, ?string $body = null, ?string $url = null): void
    {
        User::query()->where('is_active', true)->with('role.permissions')->get()
            ->filter(fn (User $u) => $u->isAdmin() && (! $permission || $u->hasPermission($permission)))
            ->each(fn (User $u) => self::user($u, $type, $title, $body, $url, [], false));
    }
}
