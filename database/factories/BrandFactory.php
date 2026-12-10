<?php

namespace Database\Factories;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Brand> */
class BrandFactory extends Factory
{
    protected $model = Brand::class;

    public function definition(): array
    {
        $name = fake()->unique()->randomElement(['Yamaha', 'Honda', 'Suzuki', 'Kawasaki', 'KTM', 'Ducati', 'Royal Enfield', 'Bajaj', 'TVS', 'Hero', 'Triumph', 'BMW Motorrad']);

        return [
            'name' => $name,
            'country' => fake()->randomElement(['Japan', 'India', 'Italy', 'Austria', 'UK', 'Germany']),
            'description' => fake()->sentence(14),
            'is_active' => true,
        ];
    }
}
