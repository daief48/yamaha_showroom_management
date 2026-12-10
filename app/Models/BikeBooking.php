<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BikeBooking extends Model
{
    use HasFactory;

    protected $fillable = ['booking_no', 'user_id', 'bike_id', 'color', 'amount_paid', 'status', 'notes'];

    protected function casts(): array
    {
        return ['status' => BookingStatus::class, 'amount_paid' => 'decimal:2'];
    }

    /** e.g. BKG-20261209-A1B2C3 */
    public static function generateBookingNo(): string
    {
        do {
            $no = 'BKG-'.now()->format('Ymd').'-'.strtoupper(\Illuminate\Support\Str::random(6));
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

    public function bike(): BelongsTo
    {
        return $this->belongsTo(Bike::class)->withTrashed();
    }
}
