<?php

namespace Database\Factories;

use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $price = fake()->numberBetween(3, 450) * 50;

        return [
            'sku' => 'SP-'.fake()->unique()->numerify('#######'),
            'product_category_id' => ProductCategory::factory(),
            'brand_id' => Brand::factory(),
            'name' => fake()->randomElement(['Full Face Helmet', 'Riding Gloves', 'Synthetic Engine Oil 1L', 'Front Brake Pads', 'Drive Chain Kit', 'LED Headlight Bulb', 'Tubeless Tyre 90/90-17', 'Battery 12V 5Ah', 'Handlebar Grips', 'Disc Brake Rotor']).' '.fake()->unique()->numberBetween(1, 99999),
            'price' => $price,
            'discount_price' => fake()->boolean(25) ? round($price * 0.9, 0) : null,
            'stock' => fake()->numberBetween(0, 80),
            'low_stock_threshold' => 5,
            'weight' => fake()->randomElement(['0.2 kg', '0.5 kg', '1 kg', '1.5 kg']),
            'description' => fake()->paragraph(3),
            'is_featured' => fake()->boolean(20),
            'is_active' => true,
        ];
    }

    public function lowStock(): static
    {
        return $this->state(fn () => ['stock' => 2, 'low_stock_threshold' => 5]);
    }
}
