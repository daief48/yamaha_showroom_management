<?php

namespace Database\Factories;

use App\Models\BikeCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<BikeCategory> */
class BikeCategoryFactory extends Factory
{
    protected $model = BikeCategory::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Sport', 'Naked', 'Cruiser', 'Commuter', 'Scooter', 'Adventure', 'Classic', 'Electric']),
            'description' => fake()->sentence(10),
            'sort' => fake()->numberBetween(0, 20),
            'is_active' => true,
        ];
    }
}
