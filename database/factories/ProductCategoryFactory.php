<?php

namespace Database\Factories;

use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductCategory> */
class ProductCategoryFactory extends Factory
{
    protected $model = ProductCategory::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement(['Helmets', 'Riding Gear', 'Tyres', 'Engine Oil', 'Brake Parts', 'Chains & Sprockets', 'Batteries', 'Lighting', 'Accessories', 'Mirrors']).' '.fake()->unique()->numberBetween(1, 999),
            'description' => fake()->sentence(10),
            'sort' => fake()->numberBetween(0, 20),
            'is_active' => true,
        ];
    }
}
