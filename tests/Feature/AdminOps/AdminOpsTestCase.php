<?php

namespace Tests\Feature\AdminOps;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AdminOpsTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    protected function staff(string $role = 'super_admin'): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $role)->value('id')]);
    }

    protected function customer(array $attrs = []): User
    {
        return User::factory()->create($attrs + ['role_id' => Role::where('slug', 'customer')->value('id')]);
    }
}
