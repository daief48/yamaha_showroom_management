<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\ServiceStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_no', 'user_id', 'service_id', 'customer_bike_id', 'mechanic_id', 'scheduled_date', 'time_slot',
        'status', 'service_status', 'estimated_cost', 'final_cost', 'notes', 'progress_notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'service_status' => ServiceStatus::class,
            'scheduled_date' => 'date',
            'estimated_cost' => 'decimal:2',
            'final_cost' => 'decimal:2',
        ];
    }

    /** e.g. SVC-20261209-A1B2C3 */
    public static function generateBookingNo(): string
    {
        do {
            $no = 'SVC-'.now()->format('Ymd').'-'.strtoupper(\Illuminate\Support\Str::random(6));
        } while (static::where('booking_no', $no)->exists());

        return $no;
    }

    public function getRouteKeyName(): string
    {
        return 'booking_no';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function customerBike(): BelongsTo
    {
        return $this->belongsTo(CustomerBike::class);
    }

    public function mechanic(): BelongsTo
    {
        return $this->belongsTo(Mechanic::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ServiceStatusHistory::class)->latest();
    }
}
