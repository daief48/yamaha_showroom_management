<?php

namespace Database\Factories;

use App\Models\Bike;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Review> */
class ReviewFactory extends Factory
{
    protected $model = Review::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'reviewable_type' => 'bike',
            'reviewable_id' => Bike::factory(),
            'rating' => fake()->numberBetween(3, 5),
            'title' => fake()->randomElement(['Great ride', 'Value for money', 'Superb handling', 'Highly recommended']),
            'body' => fake()->paragraph(2),
            'is_approved' => true,
        ];
    }
}
