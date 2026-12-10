<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\BikeBookingRequest;
use App\Models\Bike;
use App\Models\BikeBooking;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

class BikeBookingController extends Controller
{
    public function store(BikeBookingRequest $request, Bike $bike)
    {
        abort_unless($bike->is_active, 404);
        $user = $request->user();

        if ($bike->stock <= 0) {
            return back()->with('error', 'Sorry, this bike is currently sold out.');
        }

        $booking = DB::transaction(function () use ($request, $bike, $user) {
            $exists = BikeBooking::where('user_id', $user->id)->where('bike_id', $bike->id)
                ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])->lockForUpdate()->exists();
            if ($exists) {
                return null;
            }

            return BikeBooking::create([
                'booking_no' => BikeBooking::generateBookingNo(),
                'user_id' => $user->id,
                'bike_id' => $bike->id,
                'color' => $request->validated('color'),
                'notes' => $request->validated('notes'),
                'amount_paid' => 0,
                'status' => BookingStatus::Pending,
            ]);
        });

        if (! $booking) {
            return back()->with('error', 'You already have an active booking for this bike.');
        }

        NotificationService::user($user, 'booking', 'Bike booking received', "Booking {$booking->booking_no} for {$bike->full_name} is pending confirmation.", url('/bikes/'.$bike->slug));
        NotificationService::admins('bookings.manage', 'booking', 'New bike booking', "{$user->name} booked {$bike->full_name} ({$booking->booking_no}).", route('admin.bike-bookings.show', $booking));

        return redirect()->route('bikes.show', $bike)->with('success', "Booking {$booking->booking_no} received! Our team will contact you.");
    }
}
