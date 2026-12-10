<?php

namespace App\Http\Controllers\Customer;

use App\Enums\BookingStatus;
use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Models\ServiceBooking;
use App\Services\ServiceBookingService;
use Illuminate\Http\Request;

class MyServiceController extends Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;

    public function index(Request $request)
    {
        $bookings = $request->user()->serviceBookings()->with(['service', 'customerBike'])
            ->whereNotIn('status', [BookingStatus::Completed->value])
            ->latest('scheduled_date')->paginate(10);

        return view('customer.services.index', compact('bookings'));
    }

    public function history(Request $request)
    {
        $bookings = $request->user()->serviceBookings()->with(['service', 'customerBike'])
            ->where('status', BookingStatus::Completed->value)->latest('scheduled_date')->paginate(10);

        return view('customer.services.history', [
            'bookings' => $bookings,
            'totalSpent' => (float) $request->user()->serviceBookings()->where('status', BookingStatus::Completed->value)->sum('final_cost'),
        ]);
    }

    public function show(ServiceBooking $booking)
    {
        $this->authorize('view', $booking);
        $booking->load(['service', 'customerBike', 'mechanic', 'histories.user']);

        return view('customer.services.show', [
            'booking' => $booking,
            'steps' => [ServiceStatus::Received, ServiceStatus::InProgress, ServiceStatus::QualityCheck, ServiceStatus::Completed, ServiceStatus::Delivered],
            'canCancel' => $booking->status === BookingStatus::Pending,
        ]);
    }

    public function cancel(Request $request, ServiceBooking $booking, ServiceBookingService $svc)
    {
        $this->authorize('update', $booking);
        if ($booking->status !== BookingStatus::Pending) {
            return back()->with('error', 'Only pending appointments can be cancelled online. Please call the workshop.');
        }
        $svc->cancel($booking, 'Cancelled by customer', $request->user());

        return redirect()->route('customer.services.show', $booking)->with('success', 'Appointment cancelled.');
    }
}
