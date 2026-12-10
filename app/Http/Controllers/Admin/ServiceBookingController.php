<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\ServiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Ops\AssignMechanicRequest;
use App\Http\Requests\Admin\Ops\BookingDecisionRequest;
use App\Http\Requests\Admin\Ops\BookingProgressRequest;
use App\Models\Mechanic;
use App\Models\ServiceBooking;
use App\Services\AuditLogger;
use App\Services\ServiceBookingService;
use App\Services\SlotService;
use Illuminate\Http\Request;

class ServiceBookingController extends Controller
{
    public function __construct(private ServiceBookingService $bookings) {}

    public function index(Request $request)
    {
        $q = ServiceBooking::query()->with(['user:id,name,phone', 'service:id,name', 'mechanic:id,name', 'customerBike']);
        $q->when($request->filled('status'), fn ($s) => $s->where('status', $request->string('status')))
            ->when($request->filled('service_status'), fn ($s) => $s->where('service_status', $request->string('service_status')))
            ->when($request->filled('mechanic'), fn ($s) => $s->where('mechanic_id', $request->integer('mechanic')))
            ->when($request->filled('date'), fn ($s) => $s->whereDate('scheduled_date', $request->date('date')))
            ->when($request->filled('q'), function ($s) use ($request) {
                $t = '%'.trim($request->string('q')).'%';
                $s->where(fn ($w) => $w->where('booking_no', 'like', $t)->orWhereHas('user', fn ($u) => $u->where('name', 'like', $t)->orWhere('phone', 'like', $t)));
            });

        return view('admin.service-bookings.index', [
            'bookings' => $q->orderByDesc('scheduled_date')->orderByDesc('id')->paginate(15)->withQueryString(),
            'statuses' => BookingStatus::options(),
            'serviceStatuses' => ServiceStatus::options(),
            'mechanics' => Mechanic::orderBy('name')->get(['id', 'name']),
            'todayCount' => ServiceBooking::whereDate('scheduled_date', today())->whereNotIn('status', ['cancelled', 'rejected'])->count(),
        ]);
    }

    public function show(ServiceBooking $booking)
    {
        $booking->load(['user', 'service', 'customerBike', 'mechanic', 'histories.user']);

        $busy = ServiceBooking::query()->whereDate('scheduled_date', $booking->scheduled_date->toDateString())
            ->where('id', '!=', $booking->id)->whereNotIn('status', ['cancelled', 'rejected'])
            ->whereNotNull('mechanic_id')->get(['mechanic_id', 'time_slot']);
        $mechanics = Mechanic::active()->orderBy('name')->get()->map(function ($m) use ($busy, $booking) {
            $m->setAttribute('day_load', $busy->where('mechanic_id', $m->id)->count());
            $m->setAttribute('slot_busy', $busy->where('mechanic_id', $m->id)->where('time_slot', $booking->time_slot)->isNotEmpty());

            return $m;
        });

        $next = ServiceBookingService::TRANSITIONS[$booking->service_status->value] ?? [];

        return view('admin.service-bookings.show', [
            'booking' => $booking,
            'mechanics' => $mechanics,
            'nextStatuses' => collect($next)->mapWithKeys(fn ($v) => [$v => ServiceStatus::from($v)->label()])->all(),
            'canCancel' => in_array($booking->status, [BookingStatus::Pending, BookingStatus::Confirmed], true) && $booking->service_status === ServiceStatus::Received,
        ]);
    }

    public function schedule(Request $request)
    {
        $date = $request->filled('date') ? $request->date('date')->startOfDay() : today();
        $bookings = ServiceBooking::query()->with(['user:id,name,phone', 'service:id,name,duration_minutes', 'mechanic:id,name', 'customerBike'])
            ->whereDate('scheduled_date', $date)->whereNotIn('status', ['cancelled', 'rejected'])
            ->orderBy('time_slot')->get();

        return view('admin.service-bookings.schedule', [
            'date' => $date,
            'bySlot' => $bookings->groupBy('time_slot'),
            'total' => $bookings->count(),
            'unassigned' => $bookings->whereNull('mechanic_id')->count(),
            'mechanics' => Mechanic::active()->orderBy('name')->get(),
            'byMechanic' => $bookings->whereNotNull('mechanic_id')->groupBy('mechanic_id'),
        ]);
    }

    public function confirm(BookingDecisionRequest $request, ServiceBooking $booking)
    {
        $this->bookings->confirm($booking);
        AuditLogger::log('service_booking.confirmed', $booking);

        return back()->with('success', "Booking {$booking->booking_no} confirmed.");
    }

    public function reject(BookingDecisionRequest $request, ServiceBooking $booking)
    {
        $this->bookings->reject($booking, $request->validated('note'));
        AuditLogger::log('service_booking.rejected', $booking, ['reason' => $request->validated('note')]);

        return back()->with('success', "Booking {$booking->booking_no} rejected.");
    }

    public function cancel(BookingDecisionRequest $request, ServiceBooking $booking)
    {
        $this->bookings->cancel($booking, $request->validated('note'), $request->user());
        AuditLogger::log('service_booking.cancelled', $booking);

        return back()->with('success', "Booking {$booking->booking_no} cancelled.");
    }

    public function assign(AssignMechanicRequest $request, ServiceBooking $booking)
    {
        $mechanic = Mechanic::findOrFail($request->validated('mechanic_id'));
        $this->bookings->assignMechanic($booking, $mechanic);
        AuditLogger::log('service_booking.mechanic_assigned', $booking, ['mechanic' => $mechanic->name]);

        return back()->with('success', "{$mechanic->name} assigned.");
    }

    public function progress(BookingProgressRequest $request, ServiceBooking $booking)
    {
        $d = $request->validated();
        $this->bookings->updateProgress($booking, ServiceStatus::from($d['service_status']), $d['progress_notes'] ?? null, $d['final_cost'] ?? null);
        AuditLogger::log('service_booking.progress', $booking, ['service_status' => $d['service_status']]);

        return back()->with('success', 'Progress updated and customer notified.');
    }
}
