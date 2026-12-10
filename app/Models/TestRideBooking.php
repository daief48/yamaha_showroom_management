<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TestRideBooking extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'bike_id', 'name', 'phone', 'preferred_date', 'time_slot', 'status', 'notes'];

    protected function casts(): array
    {
        return ['status' => BookingStatus::class, 'preferred_date' => 'date'];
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
