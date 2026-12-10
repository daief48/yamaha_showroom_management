<?php

namespace Tests\Feature\AdminQa;

use App\Models\Order;
use App\Models\Page;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminQaRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);

        return User::factory()->create(['role_id' => Role::where('slug', 'super_admin')->value('id')]);
    }

    public function test_invalid_order_status_change_shows_error_not_500(): void
    {
        $admin = $this->admin();
        $order = Order::factory()->create(['status' => 'cancelled']);
        $this->actingAs($admin)->post("/admin/orders/{$order->order_no}/status", ['status' => 'processing'])->assertRedirect();
    }

    public function test_settings_validation_error_rerenders_without_500(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->from('/admin/settings')->put('/admin/settings', ['delivery_charge_dhaka' => -5, 'service_closed_days' => ['friday']])->assertRedirect('/admin/settings');
        $this->actingAs($admin)->withSession(['_old_input' => ['service_closed_days' => ['friday']]])->get('/admin/settings')->assertOk();
    }

    public function test_cms_pages_render_publicly(): void
    {
        Page::create(['slug' => 'terms', 'title' => 'Terms QA', 'body' => '<p>Body QA</p><script>x()</script>']);
        $this->get('/terms')->assertOk()->assertSee('Body QA')->assertDontSee('<script>x()', false);
        $this->get('/pages/nope')->assertNotFound();
    }

    public function test_contact_message_handled_toggle_and_show(): void
    {
        $admin = $this->admin();
        $m = \App\Models\ContactMessage::create(['name' => 'A', 'email' => 'a@b.test', 'subject' => 'S', 'message' => 'Hello']);
        $this->actingAs($admin)->post("/admin/contact-messages/{$m->id}/handled")->assertRedirect();
        $this->actingAs($admin)->get("/admin/contact-messages/{$m->id}")->assertOk();
        $this->actingAs($admin)->get('/admin/contact-messages?status=handled')->assertOk();
    }
}
