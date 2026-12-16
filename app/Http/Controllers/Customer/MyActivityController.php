<?php

namespace App\Http\Controllers\Customer;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\BikeBooking;
use App\Services\InvoiceService;
use Illuminate\Http\Request;

/** Read-mostly lists: my orders, bike bookings, test rides. */
class MyActivityController extends Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;

    public function orders(Request $request)
    {
        return view('customer.orders', ['orders' => $request->user()->orders()->withCount('items')->latest()->paginate(10)]);
    }

    public function bikeBookings(Request $request)
    {
        return view('customer.bike-bookings', ['bookings' => $request->user()->bikeBookings()->with('bike')->latest()->paginate(10)]);
    }

    public function cancelBikeBooking(BikeBooking $booking)
    {
        $this->authorize('update', $booking);
        if ($booking->status !== BookingStatus::Pending) {
            return back()->with('error', 'Only pending bookings can be cancelled online.');
        }
        $booking->update(['status' => BookingStatus::Cancelled]);

        return back()->with('success', 'Booking cancelled.');
    }

    public function bikeBookingInvoice(BikeBooking $booking, InvoiceService $invoices)
    {
        $this->authorize('view', $booking);

        return $invoices->downloadBikeBooking($booking);
    }

    public function testRides(Request $request)
    {
        return view('customer.test-rides', ['rides' => $request->user()->testRideBookings()->with('bike')->latest('preferred_date')->paginate(10)]);
    }
}
