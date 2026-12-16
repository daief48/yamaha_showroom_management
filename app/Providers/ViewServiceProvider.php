<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class ViewServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.tailwind-dark');
        Paginator::defaultSimpleView('vendor.pagination.simple-dark');

        View::composer('layouts.app', function ($view) {
            $view->with('navCartCount', cart_count())->with('navWishlistCount', wishlist_count());
        });

        View::composer('layouts.admin', function ($view) {
            $notes = collect();
            $unread = 0;
            try {
                if (auth()->check() && Schema::hasTable('notifications')) {
                    $base = \App\Models\Notification::query()->where('user_id', auth()->id());
                    $unread = (clone $base)->whereNull('read_at')->count();
                    $notes = $base->latest()->limit(8)->get();
                }
            } catch (\Throwable) {
            }
            $view->with('adminNotifications', $notes)->with('adminUnread', $unread);
        });

        // Live "needs attention" counters shown as badges on the admin sidebar.
        View::composer('partials.admin-sidebar', function ($view) {
            $counts = [];
            if (auth()->check()) {
                $pending = \App\Enums\BookingStatus::Pending->value;
                $tally = [
                    'test_rides' => fn () => \App\Models\TestRideBooking::where('status', $pending)->count(),
                    'bike_bookings' => fn () => \App\Models\BikeBooking::where('status', $pending)->count(),
                    'service_bookings' => fn () => \App\Models\ServiceBooking::where('status', $pending)->count(),
                    'orders' => fn () => \App\Models\Order::where('status', \App\Enums\OrderStatus::Pending->value)->count(),
                    'messages' => fn () => \App\Models\ContactMessage::whereNull('read_at')->count(),
                ];
                foreach ($tally as $key => $fn) {
                    try {
                        $counts[$key] = (int) $fn();
                    } catch (\Throwable) {
                    }
                }
            }
            $view->with('navCounts', $counts);
        });
    }
}
