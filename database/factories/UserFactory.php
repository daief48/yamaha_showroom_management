<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    protected static ?string $password;

    private const NAMES = ['Rahim Uddin', 'Karim Hossain', 'Nusrat Jahan', 'Tanvir Ahmed', 'Sadia Rahman', 'Imran Khan', 'Farhana Akter', 'Mehedi Hasan', 'Sumaiya Islam', 'Arif Chowdhury', 'Jubayer Alam', 'Tasnim Sultana'];

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(self::NAMES),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '01'.fake()->randomElement(['7', '8', '9', '5', '3']).fake()->numerify('########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }

    /** Assign a role by slug (creates the role row if missing; permissions come from RolePermissionSeeder). */
    public function role(string $slug): static
    {
        return $this->state(fn () => ['role_id' => Role::firstOrCreate(['slug' => $slug], ['name' => ucwords(str_replace('_', ' ', $slug))])->id]);
    }

    public function customer(): static
    {
        return $this->role('customer');
    }

    public function admin(): static
    {
        return $this->role('super_admin');
    }
}
