<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Bike;
use App\Models\TestRideBooking;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TestRideBooking> */
class TestRideBookingFactory extends Factory
{
    protected $model = TestRideBooking::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'bike_id' => Bike::factory(),
            'name' => fake()->randomElement(['Rahim Uddin', 'Nusrat Jahan']),
            'phone' => '017'.fake()->numerify('########'),
            'preferred_date' => fake()->dateTimeBetween('+1 day', '+14 days'),
            'time_slot' => fake()->randomElement(['10:00 - 12:00', '14:00 - 16:00']),
            'status' => BookingStatus::Pending,
        ];
    }
}
