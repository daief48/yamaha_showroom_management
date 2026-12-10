<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\BookingStatusRequest;
use App\Models\TestRideBooking;
use App\Services\AuditLogger;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class TestRideController extends Controller
{
    /** Allowed next states per current state. */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'rejected', 'cancelled'],
        'confirmed' => ['completed', 'cancelled'],
        'rejected' => [], 'completed' => [], 'cancelled' => [],
    ];

    public function index(Request $request)
    {
        $rides = TestRideBooking::query()->with(['bike.brand', 'user'])
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('date'), fn ($q, $v) => $q->whereDate('preferred_date', $v))
            ->when($request->query('q'), fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%{$v}%")->orWhere('phone', 'like', "%{$v}%")
                ->orWhereHas('bike', fn ($b) => $b->where('name', 'like', "%{$v}%"))))
            ->latest('preferred_date')->latest('id')->paginate(15)->withQueryString();

        return view('admin.test-rides.index', ['rides' => $rides, 'statuses' => BookingStatus::options()]);
    }

    public function show(TestRideBooking $testRide)
    {
        return view('admin.test-rides.show', ['ride' => $testRide->load(['bike.brand', 'user']), 'next' => self::TRANSITIONS[$testRide->status->value]]);
    }

    public function updateStatus(BookingStatusRequest $request, TestRideBooking $testRide)
    {
        $new = BookingStatus::from($request->validated('status'));
        if (! in_array($new->value, self::TRANSITIONS[$testRide->status->value], true)) {
            return back()->with('error', "Cannot change a {$testRide->status->label()} test ride to {$new->label()}.");
        }

        $old = $testRide->status;
        $note = $request->validated('admin_note');
        $testRide->update(['status' => $new, 'notes' => $note ? trim(($testRide->notes ? $testRide->notes."\n" : '').'['.now()->format('d M H:i').' Admin] '.$note) : $testRide->notes]);
        AuditLogger::log('status_changed', $testRide, ['status' => ['old' => $old->value, 'new' => $new->value], 'note' => $note]);

        if ($testRide->user_id) {
            $bike = $testRide->bike?->full_name ?? 'your bike';
            NotificationService::user($testRide->user_id, 'test_ride', "Test ride {$new->label()}",
                "Your test ride for {$bike} on {$testRide->preferred_date->format('d M Y')} is now {$new->label()}.".($note ? " Note: {$note}" : ''),
                url('/dashboard'));
        }

        return back()->with('success', "Test ride marked {$new->label()}.");
    }
}
