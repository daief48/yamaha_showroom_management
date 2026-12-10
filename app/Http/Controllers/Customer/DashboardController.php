<?php

namespace App\Http\Controllers\Customer;

use App\Enums\BookingStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        if ($user->isAdmin() && Route::has('admin.dashboard')) {
            return redirect()->route('admin.dashboard');
        }

        $activeOrders = $user->orders()->whereNotIn('status', [OrderStatus::Delivered->value, OrderStatus::Cancelled->value, OrderStatus::Refunded->value])->count();
        $upcoming = $user->serviceBookings()->with('service')
            ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])
            ->whereDate('scheduled_date', '>=', today())->orderBy('scheduled_date')->get();

        return view('customer.dashboard', [
            'activeOrders' => $activeOrders,
            'upcoming' => $upcoming,
            'garageCount' => $user->customerBikes()->count(),
            'wishlistCount' => Wishlist::where('user_id', $user->id)->count(),
            'unread' => $user->unreadNotifications()->count(),
            'recentOrders' => $user->orders()->latest()->take(4)->get(),
            'activity' => $user->notifications()->latest()->take(6)->get(),
            'testRides' => $user->testRideBookings()->with('bike')->whereDate('preferred_date', '>=', today())->orderBy('preferred_date')->take(3)->get(),
        ]);
    }
}
