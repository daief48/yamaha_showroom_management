<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Models\ServiceBooking;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * Workshop appointment slots.
 * Settings: service_time_slots (JSON array, comma or one-per-line list; e.g. "09:00" or "09:00 - 11:00"), service_slot_capacity (int, default 3),
 * service_closed_days (weekday names or 0-6 numbers, comma list or JSON; default "friday"), service_booking_window_days (default 30).
 */
class SlotService
{
    public const DEFAULT_SLOTS = ['09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00'];

    public static function listSetting(string $key, array $default): array
    {
        $raw = setting($key);
        if (is_array($raw)) {
            $list = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            $list = is_array($decoded) ? $decoded : preg_split('/\s*[,
]+\s*/', trim($raw));
        } else {
            return $default;
        }

        return array_values(array_filter(array_map(fn ($v) => trim((string) $v), $list), fn ($v) => $v !== ''));
    }

    public function slots(): array
    {
        return self::listSetting('service_time_slots', self::DEFAULT_SLOTS);
    }

    public function capacity(): int
    {
        return max(1, (int) setting('service_slot_capacity', 3) ?: 3);
    }

    public function windowDays(): int
    {
        return max(1, (int) setting('service_booking_window_days', 30) ?: 30);
    }

    /** @return int[] ISO-less day numbers 0 (Sunday) - 6 (Saturday) */
    public function closedDays(): array
    {
        $map = ['sunday' => 0, 'monday' => 1, 'tuesday' => 2, 'wednesday' => 3, 'thursday' => 4, 'friday' => 5, 'saturday' => 6];
        $out = [];
        foreach (self::listSetting('service_closed_days', ['friday']) as $v) {
            $k = strtolower($v);
            $full = collect(array_keys($map))->first(fn ($n) => strlen($k) >= 3 && str_starts_with($n, $k));
            if (isset($map[$k])) {
                $out[] = $map[$k];
            } elseif ($full) {
                $out[] = $map[$full];
            } elseif (ctype_digit($k) && (int) $k >= 0 && (int) $k <= 6) {
                $out[] = (int) $k;
            }
        }

        return array_values(array_unique($out));
    }

    public function minDate(): Carbon
    {
        return today()->addDay();
    }

    public function maxDate(): Carbon
    {
        return today()->addDays($this->windowDays());
    }

    public function isClosed(CarbonInterface|string $date): bool
    {
        return in_array(Carbon::parse($date)->dayOfWeek, $this->closedDays(), true);
    }

    public function inWindow(CarbonInterface|string $date): bool
    {
        $d = Carbon::parse($date)->startOfDay();

        return $d->betweenIncluded($this->minDate(), $this->maxDate());
    }

    public function isValidSlot(string $slot): bool
    {
        return in_array($slot, $this->slots(), true);
    }

    public static function label(string $slot): string
    {
        return collect(preg_split('/\s*-\s*/', $slot))->map(function ($part) {
            try {
                return Carbon::createFromFormat('H:i', trim($part))->format('g:i A');
            } catch (\Throwable) {
                return $part;
            }
        })->implode(' - ');
    }

    public function booked(CarbonInterface|string $date, string $slot, ?int $exceptBookingId = null): int
    {
        return ServiceBooking::query()
            ->whereDate('scheduled_date', Carbon::parse($date)->toDateString())
            ->where('time_slot', $slot)
            ->whereNotIn('status', [BookingStatus::Cancelled->value, BookingStatus::Rejected->value])
            ->when($exceptBookingId, fn ($q) => $q->where('id', '!=', $exceptBookingId))
            ->count();
    }

    public function hasCapacity(CarbonInterface|string $date, string $slot): bool
    {
        return $this->booked($date, $slot) < $this->capacity();
    }

    /** @return array{closed:bool, slots:array<int,array{time:string,label:string,remaining:int,available:bool}>} */
    public function availability(CarbonInterface|string $date): array
    {
        $date = Carbon::parse($date);
        if ($this->isClosed($date) || ! $this->inWindow($date)) {
            return ['closed' => true, 'slots' => []];
        }
        $cap = $this->capacity();
        $counts = ServiceBooking::query()
            ->whereDate('scheduled_date', $date->toDateString())
            ->whereNotIn('status', [BookingStatus::Cancelled->value, BookingStatus::Rejected->value])
            ->selectRaw('time_slot, count(*) as c')->groupBy('time_slot')->pluck('c', 'time_slot');

        $slots = collect($this->slots())->map(function ($s) use ($counts, $cap) {
            $remaining = max(0, $cap - (int) ($counts[$s] ?? 0));

            return ['time' => $s, 'label' => self::label($s), 'remaining' => $remaining, 'available' => $remaining > 0];
        })->all();

        return ['closed' => false, 'slots' => $slots];
    }
}
