<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;

    public function index(Request $request)
    {
        return view('customer.notifications', [
            'notifications' => $request->user()->notifications()->latest()->paginate(15),
            'unread' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    /** Marks as read, then follows the notification's own link when it is a local URL. */
    public function read(Request $request, Notification $notification)
    {
        $this->authorize('update', $notification);
        $notification->markAsRead();

        if ($request->boolean('go') && $notification->url && (str_starts_with($notification->url, '/') || str_starts_with($notification->url, url('/')))) {
            return redirect($notification->url);
        }
        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back();
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('success', 'All notifications marked as read.');
    }
}
