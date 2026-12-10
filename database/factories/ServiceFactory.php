<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Service> */
class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['General Service', 'Oil Change', 'Brake Inspection', 'Chain Lubrication', 'Full Tune-up', 'Engine Overhaul']).' '.fake()->unique()->numberBetween(1, 9999),
            'category' => fake()->randomElement(['Maintenance', 'Repair', 'Detailing']),
            'description' => fake()->paragraph(2),
            'base_price' => fake()->numberBetween(5, 80) * 100,
            'duration_minutes' => fake()->randomElement([30, 60, 90, 180]),
            'is_package' => false,
            'includes' => ['Free pickup consultation', 'Washing', 'Safety check'],
            'is_active' => true,
        ];
    }

    public function package(): static
    {
        return $this->state(fn () => ['is_package' => true, 'base_price' => fake()->numberBetween(30, 120) * 100]);
    }
}
