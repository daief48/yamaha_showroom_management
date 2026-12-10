<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_render(): void
    {
        $this->get('/forgot-password')->assertOk();
        $this->get('/reset-password/abc?email=a@b.com')->assertOk();
    }

    public function test_reset_link_flow(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'p@example.com']);

        $this->post('/forgot-password', ['email' => 'p@example.com'])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class, function ($n) use ($user) {
            $this->post('/reset-password', [
                'token' => $n->token, 'email' => $user->email,
                'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass',
            ])->assertRedirect(route('login'));

            return true;
        });

        $this->assertTrue(\Hash::check('brand-new-pass', $user->fresh()->password));
    }

    public function test_unknown_email_gets_same_response(): void
    {
        $this->post('/forgot-password', ['email' => 'ghost@example.com'])->assertSessionHas('status');
    }

    public function test_invalid_token_rejected(): void
    {
        $user = User::factory()->create();
        $this->post('/reset-password', [
            'token' => 'bad', 'email' => $user->email, 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass',
        ])->assertSessionHasErrors('email');
    }
}
