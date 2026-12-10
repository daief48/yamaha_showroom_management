<?php

namespace Database\Factories;

use App\Models\CustomerBike;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CustomerBike> */
class CustomerBikeFactory extends Factory
{
    protected $model = CustomerBike::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'brand' => fake()->randomElement(['Yamaha', 'Honda', 'Suzuki', 'Bajaj', 'TVS']),
            'model' => fake()->randomElement(['R15', 'CBR 150R', 'Gixxer', 'Pulsar', 'Apache']),
            'year' => fake()->numberBetween(2015, 2025),
            'reg_no' => 'DHAKA METRO-LA-'.fake()->numerify('##-####'),
            'color' => fake()->randomElement(['Black', 'Red', 'Blue', 'White']),
            'odometer' => fake()->numberBetween(500, 60000),
        ];
    }
}
