<?php

namespace Database\Factories;

use App\Enums\BikeCondition;
use App\Models\Bike;
use App\Models\BikeCategory;
use App\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Bike> */
class BikeFactory extends Factory
{
    protected $model = Bike::class;

    public function definition(): array
    {
        $cc = fake()->randomElement([110, 125, 150, 160, 200, 250, 300, 400, 650, 1000]);
        $price = fake()->numberBetween(120, 3500) * 1000;
        $name = fake()->randomElement(['R15 V4', 'CBR 150R', 'Gixxer SF', 'Ninja 400', 'Duke 250', 'Classic 350', 'Pulsar N250', 'Apache RTR 200', 'FZS V3', 'Z650']).' '.fake()->unique()->numberBetween(1, 9999);

        return [
            'brand_id' => Brand::factory(),
            'bike_category_id' => BikeCategory::factory(),
            'name' => $name,
            'model_year' => fake()->numberBetween(2020, 2026),
            'condition' => BikeCondition::New,
            'price' => $price,
            'discount_price' => fake()->boolean(30) ? round($price * 0.93, -3) : null,
            'stock' => fake()->numberBetween(0, 15),
            'sku' => 'BK-'.fake()->unique()->numerify('######'),
            'engine_cc' => $cc,
            'mileage' => fake()->numberBetween(25, 55).' km/l',
            'transmission' => fake()->randomElement(['5-speed', '6-speed', 'CVT']),
            'fuel_type' => 'Petrol',
            'power' => fake()->numberBetween(9, 120).' PS',
            'torque' => fake()->numberBetween(9, 100).' Nm',
            'top_speed' => fake()->numberBetween(100, 260).' km/h',
            'weight' => fake()->numberBetween(110, 230).' kg',
            'colors' => fake()->randomElements(['Racing Red', 'Matte Black', 'Pearl White', 'Storm Blue', 'Lime Green'], 3),
            'description' => fake()->paragraph(4),
            'thumbnail' => null,
            'is_featured' => fake()->boolean(20),
            'is_active' => true,
            'views' => fake()->numberBetween(0, 5000),
        ];
    }

    public function used(): static
    {
        return $this->state(fn () => [
            'condition' => BikeCondition::Used,
            'used_km' => fake()->numberBetween(2000, 40000),
            'owner_count' => fake()->numberBetween(1, 3),
            'reg_year' => fake()->numberBetween(2017, 2024),
            'stock' => 1,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn () => ['is_featured' => true]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn () => ['stock' => 0]);
    }
}
