<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_register_page_renders(): void
    {
        $this->get('/register')->assertOk()->assertSee('Create your account');
    }

    public function test_user_can_register_as_customer(): void
    {
        $response = $this->post('/register', [
            'name' => 'Rahim Uddin',
            'email' => 'Rahim@Example.com',
            'phone' => '01712345678',
            'password' => 'secret-pass-1',
            'password_confirmation' => 'secret-pass-1',
            'terms' => '1',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticated();
        $user = User::where('email', 'rahim@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('customer'));
        $this->assertFalse($user->isAdmin());
        $this->assertNotEquals('secret-pass-1', $user->password);
    }

    public function test_registration_validates_input(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->post('/register', [
            'name' => '', 'email' => 'taken@example.com', 'phone' => '123',
            'password' => 'short', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['name', 'email', 'phone', 'password', 'terms']);

        $this->assertGuest();
    }
}
