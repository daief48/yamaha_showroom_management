<?php

namespace Database\Factories;

use App\Models\Mechanic;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Mechanic> */
class MechanicFactory extends Factory
{
    protected $model = Mechanic::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Kamal Hossain', 'Jahid Hasan', 'Rubel Mia', 'Shafiq Islam', 'Monir Khan']),
            'phone' => '018'.fake()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'specialty' => fake()->randomElement(['Engine', 'Electrical', 'Suspension', 'Brakes', 'General']),
            'is_active' => true,
        ];
    }
}
