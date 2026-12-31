<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Enums\InventoryType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Catalog\BookingStatusRequest;
use App\Models\BikeBooking;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use App\Services\InvoiceService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BikeBookingController extends Controller
{
    /** Allowed next states per current state. */
    public const TRANSITIONS = [
        'pending' => ['confirmed', 'rejected', 'cancelled'],
        'confirmed' => ['completed', 'cancelled'],
        'rejected' => [], 'completed' => [], 'cancelled' => [],
    ];

    public function index(Request $request)
    {
        $bookings = BikeBooking::query()->with(['bike.brand', 'user'])
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->query('to'), fn ($q, $v) => $q->whereDate('created_at', '<=', $v))
            ->when($request->query('q'), fn ($q, $v) => $q->where(fn ($w) => $w->where('booking_no', 'like', "%{$v}%")
                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$v}%")->orWhere('email', 'like', "%{$v}%"))
                ->orWhereHas('bike', fn ($b) => $b->where('name', 'like', "%{$v}%"))))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.bike-bookings.index', ['bookings' => $bookings, 'statuses' => BookingStatus::options()]);
    }

    public function show(BikeBooking $bikeBooking)
    {
        return view('admin.bike-bookings.show', ['booking' => $bikeBooking->load(['bike.brand', 'user']), 'next' => self::TRANSITIONS[$bikeBooking->status->value]]);
    }

    public function invoice(BikeBooking $bikeBooking, InvoiceService $invoices)
    {
        return $invoices->bikeBookingPdf($bikeBooking)->stream($invoices->bikeBookingFilename($bikeBooking));
    }

    public function updateStatus(BookingStatusRequest $request, BikeBooking $bikeBooking, InventoryService $inventory)
    {
        $new = BookingStatus::from($request->validated('status'));
        if (! in_array($new->value, self::TRANSITIONS[$bikeBooking->status->value], true)) {
            return back()->with('error', "Cannot change a {$bikeBooking->status->label()} booking to {$new->label()}.");
        }

        $old = $bikeBooking->status;
        $note = $request->validated('admin_note');

        try {
            DB::transaction(function () use ($bikeBooking, $new, $note, $inventory) {
                if ($new === BookingStatus::Completed && $bikeBooking->bike) {
                    // sale: hand over the bike, guarded against negative stock
                    $inventory->decrease($bikeBooking->bike, 1, InventoryType::Sale, $bikeBooking->booking_no, 'Bike booking completed', auth()->id());
                }
                $bikeBooking->update([
                    'status' => $new,
                    'notes' => $note ? trim(($bikeBooking->notes ? $bikeBooking->notes."\n" : '').'['.now()->format('d M H:i').' Admin] '.$note) : $bikeBooking->notes,
                ]);
            });
        } catch (RuntimeException $e) {
            return back()->with('error', 'Cannot complete this booking: '.$e->getMessage());
        }

        AuditLogger::log('status_changed', $bikeBooking, ['status' => ['old' => $old->value, 'new' => $new->value], 'note' => $note]);
        if ($bikeBooking->user_id) {
            NotificationService::user($bikeBooking->user_id, 'bike_booking', "Booking {$new->label()}",
                "Your booking {$bikeBooking->booking_no} for {$bikeBooking->bike?->full_name} is now {$new->label()}.".($note ? " Note: {$note}" : ''),
                url('/dashboard'));
        }

        return back()->with('success', "Booking marked {$new->label()}.");
    }
}
