<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Enums\ServiceStatus;
use App\Models\Service;
use App\Models\ServiceBooking;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ServiceBooking> */
class ServiceBookingFactory extends Factory
{
    protected $model = ServiceBooking::class;

    public function definition(): array
    {
        return [
            'booking_no' => ServiceBooking::generateBookingNo(),
            'user_id' => User::factory(),
            'service_id' => Service::factory(),
            'scheduled_date' => fake()->dateTimeBetween('+1 day', '+30 days'),
            'time_slot' => fake()->randomElement(['10:00 - 12:00', '12:00 - 14:00', '15:00 - 17:00']),
            'status' => BookingStatus::Pending,
            'service_status' => ServiceStatus::Received,
            'estimated_cost' => fake()->numberBetween(10, 90) * 100,
        ];
    }
}
