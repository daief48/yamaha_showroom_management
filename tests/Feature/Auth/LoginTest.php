<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Sign in');
    }

    public function test_customer_logs_in_and_lands_on_customer_dashboard(): void
    {
        $user = User::factory()->customer()->create(['email' => 'c@example.com']);

        $response = $this->post('/login', ['email' => 'c@example.com', 'password' => 'password']);

        $response->assertRedirect(Route::has('customer.dashboard') ? route('customer.dashboard') : url('/'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'login']);
    }

    public function test_admin_logs_in_and_lands_on_admin_dashboard_and_is_audited(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'a@example.com']);

        $response = $this->post('/login', ['email' => 'a@example.com', 'password' => 'password']);

        $response->assertRedirect(Route::has('admin.dashboard') ? route('admin.dashboard') : url('/'));
        $this->assertEquals(1, AuditLog::where('action', 'login')->where('user_id', $admin->id)->count());
    }

    public function test_wrong_password_fails(): void
    {
        User::factory()->create(['email' => 'x@example.com']);

        $this->post('/login', ['email' => 'x@example.com', 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create(['email' => 'off@example.com']);

        $this->post('/login', ['email' => 'off@example.com', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_login_is_throttled_after_five_failures(): void
    {
        User::factory()->create(['email' => 't@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 't@example.com', 'password' => 'wrong']);
        }
        // Even the correct password is now blocked.
        $response = $this->post('/login', ['email' => 't@example.com', 'password' => 'password']);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_remember_me_sets_cookie(): void
    {
        User::factory()->create(['email' => 'r@example.com']);

        $this->post('/login', ['email' => 'r@example.com', 'password' => 'password', 'remember' => '1'])
            ->assertCookie(\Illuminate\Support\Facades\Auth::guard('web')->getRecallerName());
    }

    public function test_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_guest_pages_redirect_authenticated_users(): void
    {
        $this->actingAs(User::factory()->customer()->create())->get('/login')->assertRedirect();
    }
}
