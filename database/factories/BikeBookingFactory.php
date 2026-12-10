<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Bike;
use App\Models\BikeBooking;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BikeBooking> */
class BikeBookingFactory extends Factory
{
    protected $model = BikeBooking::class;

    public function definition(): array
    {
        return [
            'booking_no' => BikeBooking::generateBookingNo(),
            'user_id' => User::factory(),
            'bike_id' => Bike::factory(),
            'color' => fake()->randomElement(['Racing Red', 'Matte Black']),
            'amount_paid' => fake()->randomElement([10000, 25000, 50000]),
            'status' => BookingStatus::Pending,
        ];
    }
}
