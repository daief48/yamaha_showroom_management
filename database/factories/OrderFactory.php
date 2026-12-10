<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $subtotal = fake()->numberBetween(5, 90) * 100;
        $delivery = fake()->randomElement([60, 120]);

        return [
            'order_no' => Order::generateOrderNo(),
            'user_id' => User::factory(),
            'name' => fake()->randomElement(['Rahim Uddin', 'Nusrat Jahan', 'Tanvir Ahmed']),
            'email' => fake()->safeEmail(),
            'phone' => '017'.fake()->numerify('########'),
            'address_line' => 'House '.fake()->numberBetween(1, 99).', Road '.fake()->numberBetween(1, 20),
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'postcode' => '1205',
            'subtotal' => $subtotal,
            'discount' => 0,
            'delivery_charge' => $delivery,
            'total' => $subtotal + $delivery,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => PaymentMethod::Cod,
            'delivery_zone' => 'dhaka',
            'placed_at' => now(),
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(fn () => ['status' => $status]);
    }
}
