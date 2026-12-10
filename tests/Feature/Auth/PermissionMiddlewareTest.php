<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PermissionMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        Route::middleware(['web', 'auth', 'admin'])->get('/_test/admin', fn () => 'admin-ok');
        Route::middleware(['web', 'auth', 'admin', 'permission:users.manage'])->get('/_test/users', fn () => 'users-ok');
        Route::middleware(['web', 'auth', 'permission:orders.manage,bookings.manage'])->get('/_test/any', fn () => 'any-ok');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/_test/admin')->assertRedirect('/login');
    }

    public function test_customer_is_blocked_from_admin(): void
    {
        $this->actingAs(User::factory()->customer()->create())->get('/_test/admin')->assertForbidden();
    }

    public function test_staff_can_enter_admin(): void
    {
        $this->actingAs(User::factory()->role('sales')->create())->get('/_test/admin')->assertOk();
    }

    public function test_permission_middleware_enforces_slug(): void
    {
        $sales = User::factory()->role('sales')->create();
        $this->actingAs($sales)->get('/_test/users')->assertForbidden();
        $this->actingAs($sales)->get('/_test/any')->assertOk(); // has orders.manage
    }

    public function test_super_admin_bypasses_everything(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/_test/users')->assertOk();
        $this->assertTrue(Gate::forUser($admin)->allows('anything.at.all'));
        $this->assertTrue($admin->hasPermission('settings.manage'));
    }

    public function test_role_permission_map(): void
    {
        $manager = User::factory()->role('manager')->create();
        $workshop = User::factory()->role('workshop')->create();
        $customer = User::factory()->customer()->create();

        $this->assertTrue($manager->hasPermission('orders.manage'));
        $this->assertFalse($manager->hasPermission('users.manage'));
        $this->assertTrue($workshop->hasPermission('bookings.manage'));
        $this->assertFalse($workshop->hasPermission('orders.manage'));
        $this->assertFalse($customer->hasPermission('dashboard.view'));
        $this->assertTrue(Gate::forUser($manager)->allows('orders.manage'));
        $this->assertFalse(Gate::forUser($customer)->allows('orders.manage'));
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->seed(RolePermissionSeeder::class);

        $this->assertEquals(22, \App\Models\Permission::count());
        $this->assertEquals(6, \App\Models\Role::count());
    }
}
