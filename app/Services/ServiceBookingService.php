<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ServiceStatus;
use App\Models\CustomerBike;
use App\Models\Mechanic;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\ServiceStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceBookingService
{
    /** Valid forward transitions of the workshop pipeline. */
    public const TRANSITIONS = [
        'received' => ['in_progress'],
        'in_progress' => ['quality_check'],
        'quality_check' => ['completed'],
        'completed' => ['delivered'],
        'delivered' => [],
        'cancelled' => [],
    ];

    public function __construct(private SlotService $slots, private ServiceEstimator $estimator) {}

    public static function canTransition(ServiceStatus $from, ServiceStatus $to): bool
    {
        return in_array($to->value, self::TRANSITIONS[$from->value] ?? [], true);
    }

    /**
     * Create an appointment. $data: service_id, scheduled_date, time_slot, notes?, include_parts?,
     * customer_bike_id? (must belong to $user) OR new_bike? [brand, model, year?, reg_no?, color?, engine_cc?, odometer?].
     */
    public function create(User $user, array $data): ServiceBooking
    {
        $service = Service::active()->findOrFail($data['service_id']);
        $date = \Carbon\Carbon::parse($data['scheduled_date'])->startOfDay();
        $slot = (string) $data['time_slot'];

        if (! $this->slots->inWindow($date) || $this->slots->isClosed($date)) {
            throw ValidationException::withMessages(['scheduled_date' => 'The workshop is not accepting appointments on this date.']);
        }
        if (! $this->slots->isValidSlot($slot)) {
            throw ValidationException::withMessages(['time_slot' => 'Please choose a valid time slot.']);
        }

        $booking = DB::transaction(function () use ($user, $data, $service, $date, $slot) {
            // Serialise concurrent bookings for the same slot (row lock on existing bookings; best-effort on empty slots).
            ServiceBooking::query()->whereDate('scheduled_date', $date->toDateString())->where('time_slot', $slot)->lockForUpdate()->get(['id']);
            if (! $this->slots->hasCapacity($date, $slot)) {
                throw ValidationException::withMessages(['time_slot' => 'That time slot is fully booked. Please choose another.']);
            }

            $bike = null;
            if (! empty($data['customer_bike_id'])) {
                $bike = CustomerBike::where('user_id', $user->id)->find($data['customer_bike_id']);
                if (! $bike) {
                    throw ValidationException::withMessages(['customer_bike_id' => 'Please choose one of your own bikes.']);
                }
            } elseif (! empty($data['new_bike'])) {
                $nb = $data['new_bike'];
                $bike = new CustomerBike(['user_id' => $user->id, 'brand' => $nb['brand'], 'model' => $nb['model'], 'year' => $nb['year'] ?? null,
                    'reg_no' => $nb['reg_no'] ?? null, 'color' => $nb['color'] ?? null, 'odometer' => $nb['odometer'] ?? null]);
                $bike->forceFill(['engine_cc' => $nb['engine_cc'] ?? null])->save();
            }

            $cc = $bike?->engine_cc ?: ($data['engine_cc'] ?? null);
            $estimate = $this->estimator->estimate($service, $cc ? (int) $cc : null, (bool) ($data['include_parts'] ?? false));

            $booking = ServiceBooking::create([
                'booking_no' => ServiceBooking::generateBookingNo(),
                'user_id' => $user->id,
                'service_id' => $service->id,
                'customer_bike_id' => $bike?->id,
                'scheduled_date' => $date->toDateString(),
                'time_slot' => $slot,
                'status' => BookingStatus::Pending,
                'service_status' => ServiceStatus::Received,
                'estimated_cost' => $estimate['total'],
                'notes' => $data['notes'] ?? null,
            ]);
            $this->history($booking, ServiceStatus::Received, 'Appointment requested by customer', $user->id);

            return $booking;
        });

        NotificationService::user($user, 'service', 'Service request received',
            "We received your {$service->name} request ({$booking->booking_no}) for {$date->format('d M Y')} at ".SlotService::label($slot).'. We will confirm shortly.',
            route('customer.services.show', $booking));
        NotificationService::admins('bookings.manage', 'service', 'New service booking',
            "{$user->name} booked {$service->name} for {$date->format('d M Y')} ".SlotService::label($slot)." ({$booking->booking_no}).",
            self::adminUrl($booking));

        return $booking;
    }

    /** Confirm a pending appointment, optionally assigning a mechanic. */
    public function confirm(ServiceBooking $booking, ?int $mechanicId = null): ServiceBooking
    {
        DB::transaction(function () use (&$booking, $mechanicId) {
            $booking = ServiceBooking::lockForUpdate()->findOrFail($booking->id);
            if ($booking->status !== BookingStatus::Pending) {
                throw ValidationException::withMessages(['status' => 'Only pending bookings can be confirmed.']);
            }
            if ($mechanicId) {
                $this->assignMechanic($booking, Mechanic::findOrFail($mechanicId), false);
            }
            $booking->update(['status' => BookingStatus::Confirmed]);
            $this->history($booking, $booking->service_status, 'Booking confirmed'.($booking->mechanic ? ' - mechanic: '.$booking->mechanic->name : ''));
        });

        $this->notify($booking, 'Service booking confirmed', "Your appointment {$booking->booking_no} on {$booking->scheduled_date->format('d M Y')} at ".SlotService::label((string) $booking->time_slot).' is confirmed.');

        return $booking->refresh();
    }

    public function reject(ServiceBooking $booking, string $reason): ServiceBooking
    {
        DB::transaction(function () use (&$booking, $reason) {
            $booking = ServiceBooking::lockForUpdate()->findOrFail($booking->id);
            if ($booking->status !== BookingStatus::Pending) {
                throw ValidationException::withMessages(['status' => 'Only pending bookings can be rejected.']);
            }
            $booking->update(['status' => BookingStatus::Rejected, 'service_status' => ServiceStatus::Cancelled, 'progress_notes' => $reason]);
            $this->history($booking, ServiceStatus::Cancelled, 'Rejected: '.$reason);
        });

        $this->notify($booking, 'Service booking declined', "Sorry, we could not accept {$booking->booking_no}. Reason: {$reason}");

        return $booking->refresh();
    }

    /** Cancel before work starts (pending, or confirmed while still in "received"). */
    public function cancel(ServiceBooking $booking, ?string $reason = null, ?User $by = null): ServiceBooking
    {
        DB::transaction(function () use (&$booking, $reason, $by) {
            $booking = ServiceBooking::lockForUpdate()->findOrFail($booking->id);
            if (! in_array($booking->status, [BookingStatus::Pending, BookingStatus::Confirmed], true) || $booking->service_status !== ServiceStatus::Received) {
                throw ValidationException::withMessages(['status' => 'This booking can no longer be cancelled.']);
            }
            $booking->update(['status' => BookingStatus::Cancelled, 'service_status' => ServiceStatus::Cancelled]);
            $this->history($booking, ServiceStatus::Cancelled, 'Cancelled'.($reason ? ': '.$reason : ''), $by?->id);
        });

        $this->notify($booking, 'Service booking cancelled', "Appointment {$booking->booking_no} was cancelled.");
        if ($by && $by->id === $booking->user_id) {
            NotificationService::admins('bookings.manage', 'service', 'Service booking cancelled', "{$booking->booking_no} was cancelled by the customer.", self::adminUrl($booking));
        }

        return $booking->refresh();
    }

    /** Assign a mechanic: must be active and free in the same date + slot. */
    public function assignMechanic(ServiceBooking $booking, Mechanic $mechanic, bool $notify = true): ServiceBooking
    {
        if (! $mechanic->is_active) {
            throw ValidationException::withMessages(['mechanic_id' => 'This mechanic is not active.']);
        }
        $clash = ServiceBooking::query()
            ->where('mechanic_id', $mechanic->id)
            ->where('id', '!=', $booking->id)
            ->whereDate('scheduled_date', $booking->scheduled_date->toDateString())
            ->where('time_slot', $booking->time_slot)
            ->whereNotIn('status', [BookingStatus::Cancelled->value, BookingStatus::Rejected->value])
            ->exists();
        if ($clash) {
            throw ValidationException::withMessages(['mechanic_id' => "{$mechanic->name} is already booked for this date and time slot."]);
        }

        $booking->update(['mechanic_id' => $mechanic->id]);
        $booking->setRelation('mechanic', $mechanic);

        if ($notify) {
            $this->history($booking, $booking->service_status, "Mechanic assigned: {$mechanic->name}");
            $this->notify($booking, 'Mechanic assigned', "{$mechanic->name} will handle your service {$booking->booking_no}.");
        }

        return $booking;
    }

    /** Move along the pipeline (or just update note / final cost when status is unchanged). */
    public function updateProgress(ServiceBooking $booking, ServiceStatus $to, ?string $note = null, float|int|string|null $finalCost = null): ServiceBooking
    {
        $changed = false;
        DB::transaction(function () use (&$booking, $to, $note, $finalCost, &$changed) {
            $booking = ServiceBooking::lockForUpdate()->findOrFail($booking->id);
            $from = $booking->service_status;

            if ($booking->status !== BookingStatus::Confirmed && $booking->status !== BookingStatus::Completed) {
                throw ValidationException::withMessages(['service_status' => 'The booking must be confirmed before work progresses.']);
            }
            $changed = $from !== $to;
            if ($changed && ! self::canTransition($from, $to)) {
                throw ValidationException::withMessages(['service_status' => "Cannot move from {$from->label()} to {$to->label()}."]);
            }

            $attrs = [];
            if ($note !== null && $note !== '') {
                $attrs['progress_notes'] = $note;
            }
            if ($finalCost !== null && $finalCost !== '') {
                $attrs['final_cost'] = $finalCost;
            }
            if ($changed) {
                $attrs['service_status'] = $to;
                if ($to === ServiceStatus::Completed || $to === ServiceStatus::Delivered) {
                    $attrs['status'] = BookingStatus::Completed;
                    $attrs['final_cost'] ??= $booking->final_cost ?? $booking->estimated_cost;
                }
            }
            $booking->update($attrs);
            if ($changed) {
                $this->history($booking, $to, $note);
            }
        });

        if ($changed) {
            $this->notify($booking, 'Service update: '.$to->label(), "Your service {$booking->booking_no} is now \"{$to->label()}\"".($note ? ". {$note}" : '.'));
        }

        return $booking->refresh();
    }

    private function history(ServiceBooking $booking, ServiceStatus $status, ?string $note = null, ?int $userId = null): ServiceStatusHistory
    {
        return ServiceStatusHistory::create([
            'service_booking_id' => $booking->id,
            'status' => $status,
            'note' => $note,
            'user_id' => $userId ?? Auth::id(),
        ]);
    }

    private function notify(ServiceBooking $booking, string $title, string $body): void
    {
        if ($booking->user_id) {
            NotificationService::user($booking->user_id, 'service', $title, $body, route('customer.services.show', $booking));
        }
    }

    private static function adminUrl(ServiceBooking $booking): string
    {
        foreach (['admin.service-bookings.show', 'admin.bookings.service.show'] as $name) {
            if (\Illuminate\Support\Facades\Route::has($name)) {
                return route($name, $booking);
            }
        }

        return url('/admin');
    }
}
