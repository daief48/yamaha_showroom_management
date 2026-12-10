<?php

namespace Database\Factories;

use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Coupon> */
class CouponFactory extends Factory
{
    protected $model = Coupon::class;

    public function definition(): array
    {
        $percent = fake()->boolean(60);

        return [
            'code' => strtoupper(fake()->unique()->bothify('APEX##??')),
            'type' => $percent ? 'percent' : 'fixed',
            'value' => $percent ? fake()->randomElement([5, 10, 15]) : fake()->randomElement([100, 200, 500]),
            'min_order' => 1000,
            'max_discount' => $percent ? 1000 : null,
            'usage_limit' => 100,
            'used_count' => 0,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonths(3),
            'is_active' => true,
        ];
    }

    public function expired(): static
    {
        return $this->state(fn () => ['expires_at' => now()->subDay()]);
    }
}
