<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Address> */
class AddressFactory extends Factory
{
    protected $model = Address::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => fake()->randomElement(['Home', 'Office']),
            'name' => fake()->randomElement(['Rahim Uddin', 'Nusrat Jahan', 'Tanvir Ahmed']),
            'phone' => '017'.fake()->numerify('########'),
            'address_line' => 'House '.fake()->numberBetween(1, 120).', Road '.fake()->numberBetween(1, 30).', '.fake()->randomElement(['Dhanmondi', 'Uttara', 'Mirpur', 'Gulshan', 'Banani']),
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'postcode' => fake()->randomElement(['1205', '1230', '1216', '1212']),
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(fn () => ['is_default' => true]);
    }
}
