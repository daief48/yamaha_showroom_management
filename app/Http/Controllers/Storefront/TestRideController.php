<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\TestRideRequest;
use App\Models\Bike;
use App\Models\TestRideBooking;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TestRideController extends Controller
{
    public const DEFAULT_SLOTS = ['10:00 AM - 12:00 PM', '12:00 PM - 02:00 PM', '02:00 PM - 04:00 PM', '04:00 PM - 06:00 PM'];

    /** Slot list from setting `test_ride_slots` (JSON array or comma/newline separated). */
    public static function slots(): array
    {
        $raw = setting('test_ride_slots');
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            $list = is_array($decoded) ? $decoded : preg_split('/[\r\n,]+/', $raw);
            $list = array_values(array_filter(array_map('trim', array_map('strval', $list))));
            if ($list) {
                return $list;
            }
        }

        return self::DEFAULT_SLOTS;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $selected = $request->filled('bike') ? Bike::active()->where('slug', $request->query('bike'))->first() : null;
        $upcoming = $user ? TestRideBooking::with('bike')->where('user_id', $user->id)
            ->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])
            ->whereDate('preferred_date', '>=', today())->orderBy('preferred_date')->get() : collect();

        return view('storefront.test-ride.index', [
            'bikes' => Bike::active()->with('brand')->orderBy('name')->get(['id', 'brand_id', 'name', 'slug', 'model_year']),
            'selected' => $selected,
            'slots' => self::slots(),
            'upcoming' => $upcoming,
            'minDate' => now()->addDay()->toDateString(),
            'maxDate' => now()->addDays(60)->toDateString(),
        ]);
    }

    public function store(TestRideRequest $request)
    {
        $user = $request->user();
        $d = $request->validated();
        $bike = Bike::active()->findOrFail($d['bike_id']);

        $booking = DB::transaction(function () use ($user, $d) {
            // Guard slot: same bike, date & slot already taken, or user already booked that slot.
            $active = [BookingStatus::Pending->value, BookingStatus::Confirmed->value];
            $taken = TestRideBooking::where('bike_id', $d['bike_id'])->whereDate('preferred_date', $d['preferred_date'])
                ->where('time_slot', $d['time_slot'])->whereIn('status', $active)->lockForUpdate()->exists();
            $mine = TestRideBooking::where('user_id', $user->id)->whereDate('preferred_date', $d['preferred_date'])
                ->where('time_slot', $d['time_slot'])->whereIn('status', $active)->lockForUpdate()->exists();
            if ($taken || $mine) {
                return null;
            }

            return TestRideBooking::create($d + ['user_id' => $user->id, 'status' => BookingStatus::Pending]);
        });

        if (! $booking) {
            return back()->withInput()->withErrors(['time_slot' => 'That slot is already booked. Please choose another time or date.']);
        }

        $when = $booking->preferred_date->format('D, d M Y').' ('.$booking->time_slot.')';
        NotificationService::user($user, 'test_ride', 'Test ride requested', "{$bike->full_name} on {$when}. We will confirm shortly.", url('/test-ride'));
        NotificationService::admins('testrides.manage', 'test_ride', 'New test ride request', "{$booking->name} - {$bike->full_name} on {$when}.", route('admin.test-rides.show', $booking));

        return redirect()->route('test-ride.index')->with('success', 'Test ride requested! We will confirm your slot soon.');
    }

    public function destroy(Request $request, TestRideBooking $testRide)
    {
        abort_unless($request->user()->can('delete', $testRide), 403);
        if (! in_array($testRide->status, [BookingStatus::Pending, BookingStatus::Confirmed], true)) {
            return back()->with('error', 'This test ride can no longer be cancelled.');
        }
        $testRide->update(['status' => BookingStatus::Cancelled]);
        NotificationService::admins('testrides.manage', 'test_ride', 'Test ride cancelled', "{$testRide->name} cancelled their test ride on ".$testRide->preferred_date->format('d M Y').'.', route('admin.test-rides.show', $testRide));

        return $request->expectsJson() ? response()->json(['ok' => true]) : back()->with('success', 'Test ride cancelled.');
    }
}
