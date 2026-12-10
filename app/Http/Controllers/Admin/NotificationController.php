<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\System\BroadcastRequest;
use App\Jobs\BroadcastNotification;
use App\Models\Notification;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()->when($request->boolean('unread'), fn ($q) => $q->whereNull('read_at'))
            ->paginate(20)->withQueryString();

        return view('admin.notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $user->unreadNotifications()->count(),
            'canBroadcast' => $user->hasPermission('notifications.manage'),
        ]);
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('success', 'All notifications marked as read.');
    }

    public function read(Request $request, Notification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->markAsRead();

        return $request->expectsJson() ? response()->json(['ok' => true]) : back();
    }

    public function destroy(Request $request, Notification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 403);
        $notification->delete();

        return back()->with('success', 'Notification deleted.');
    }

    public function broadcast(BroadcastRequest $request)
    {
        $recipient = $request->audience === 'one' ? User::where('email', $request->email)->first() : null;
        BroadcastNotification::dispatch($request->title, $request->body, $request->url, $recipient?->id, $request->boolean('send_email'));
        AuditLogger::log('notification.broadcast', null, ['audience' => $request->audience === 'one' ? $request->email : 'all customers', 'title' => $request->title]);

        return back()->with('success', $recipient ? 'Notification sent to '.$recipient->email.'.' : 'Broadcast queued for all customers.');
    }
}
