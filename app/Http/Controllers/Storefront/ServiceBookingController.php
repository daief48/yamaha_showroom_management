<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Service\StoreServiceBookingRequest;
use App\Models\Service;
use App\Services\ServiceBookingService;
use App\Services\ServiceEstimator;
use App\Services\SlotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceBookingController extends Controller
{
    public function create(Request $request, SlotService $slots, ServiceEstimator $estimator)
    {
        $services = Service::active()->orderByDesc('is_package')->orderBy('base_price')->get();
        $selected = $services->firstWhere('slug', $request->query('service'))?->id;

        return view('service.book', [
            'services' => $services,
            'selected' => old('service_id', $selected),
            'bikes' => $request->user()->customerBikes()->latest()->get(),
            'closedDays' => $slots->closedDays(),
            'minDate' => $slots->minDate()->toDateString(),
            'maxDate' => $slots->maxDate()->toDateString(),
            'bands' => $estimator->bands(),
        ]);
    }

    public function slots(Request $request, SlotService $slots): JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);

        return response()->json($slots->availability($data['date']) + ['date' => $data['date'], 'capacity' => $slots->capacity()]);
    }

    public function store(StoreServiceBookingRequest $request, ServiceBookingService $bookings)
    {
        $booking = $bookings->create($request->user(), $request->payload());

        return redirect()->route('customer.services.show', $booking)->with('success', "Appointment requested! Your booking number is {$booking->booking_no}.");
    }
}
