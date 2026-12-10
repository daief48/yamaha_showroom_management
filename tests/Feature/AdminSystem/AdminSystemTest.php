<?php

namespace Tests\Feature\AdminSystem;

use App\Jobs\BroadcastNotification;
use App\Models\AuditLog;
use App\Models\Banner;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Notification;
use App\Models\Page;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function userWithRole(string $slug, array $attrs = []): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $slug)->value('id')] + $attrs);
    }

    private function admin(): User
    {
        return $this->userWithRole('super_admin');
    }

    public function test_all_pages_render_and_are_protected(): void
    {
        $admin = $this->admin();
        $this->userWithRole('customer');
        $page = Page::create(['slug' => 'about', 'title' => 'About', 'body' => '<p>x</p>']);
        $banner = Banner::create(['title' => 'B', 'image' => 'x.jpg', 'sort' => 1, 'is_active' => true]);
        $faq = Faq::create(['question' => 'Q', 'answer' => 'A', 'sort' => 1, 'is_active' => true]);
        $msg = ContactMessage::create(['name' => 'N', 'email' => 'n@x.test', 'subject' => 'S', 'message' => 'M']);
        AuditLog::create(['user_id' => $admin->id, 'action' => 'updated', 'changes' => ['a' => 1]]);
        Notification::create(['user_id' => $admin->id, 'type' => 'info', 'title' => 'Hello']);

        $urls = [
            route('admin.reports.index'), route('admin.reports.index', ['tab' => 'bikes']), route('admin.reports.index', ['tab' => 'service']),
            route('admin.reports.index', ['tab' => 'customers']), route('admin.reports.index', ['tab' => 'inventory']),
            route('admin.banners.index'), route('admin.banners.create'), route('admin.banners.edit', $banner),
            route('admin.pages.index'), route('admin.pages.create'), route('admin.pages.edit', $page),
            route('admin.faqs.index'), route('admin.faqs.create'), route('admin.faqs.edit', $faq),
            route('admin.contact-messages.index'), route('admin.contact-messages.show', $msg),
            route('admin.users.index'), route('admin.users.create'), route('admin.users.edit', $admin),
            route('admin.roles.index'), route('admin.roles.create'), route('admin.roles.edit', Role::where('slug', 'manager')->first()),
            route('admin.notifications.index'), route('admin.settings.index'), route('admin.audit-logs.index'),
        ];
        foreach ($urls as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->get(route('admin.audit-logs.index'))->assertSee('View diff');
    }

    public function test_permission_enforcement(): void
    {
        $content = $this->userWithRole('content');
        $this->actingAs($content)->get(route('admin.banners.index'))->assertOk();
        $this->actingAs($content)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($content)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($content)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($this->userWithRole('customer'))->get(route('admin.banners.index'))->assertForbidden();
        auth()->logout();
        $this->get(route('admin.banners.index'))->assertRedirect(route('login'));
    }

    public function test_report_endpoints_and_csv_export(): void
    {
        $admin = $this->admin();
        $r = $this->actingAs($admin)->get(route('admin.reports.index', ['from' => '2020-01-01', 'to' => '2020-01-31']));
        $r->assertOk()->assertSee('Revenue');

        $export = $this->actingAs($admin)->get(route('admin.reports.export', ['type' => 'sales', 'from' => '2020-01-01', 'to' => '2020-01-31']));
        $export->assertOk();
        $this->assertStringContainsString('text/csv', $export->headers->get('Content-Type'));
        $csv = $export->streamedContent();
        $this->assertStringContainsString('Revenue', $csv);
        $this->assertStringContainsString('Period,Orders,Revenue', $csv);

        foreach (['bikes', 'service', 'customers', 'inventory'] as $t) {
            $this->actingAs($admin)->get(route('admin.reports.export', ['type' => $t]))->assertOk();
        }
        $this->actingAs($admin)->get(route('admin.reports.export', ['type' => 'nope']))->assertNotFound();
    }

    public function test_role_matrix_saving(): void
    {
        $admin = $this->admin();
        $perms = Permission::whereIn('slug', ['bikes.manage', 'orders.manage'])->pluck('id')->all();
        $this->actingAs($admin)->post(route('admin.roles.store'), ['name' => 'Auditor', 'permissions' => $perms])->assertRedirect(route('admin.roles.index'));
        $role = Role::where('name', 'Auditor')->firstOrFail();
        $this->assertEqualsCanonicalizing($perms, $role->permissions()->pluck('permissions.id')->all());

        $this->actingAs($admin)->put(route('admin.roles.update', $role), ['name' => 'Auditor', 'permissions' => [$perms[0]]])->assertRedirect();
        $this->assertCount(1, $role->fresh()->permissions);

        $this->actingAs($admin)->delete(route('admin.roles.destroy', Role::where('slug', 'manager')->first()))->assertSessionHas('error');
        $this->assertNotNull(Role::where('slug', 'manager')->first());
        $this->actingAs($admin)->delete(route('admin.roles.destroy', $role))->assertRedirect();
        $this->assertNull(Role::find($role->id));
    }

    public function test_self_protection_rules(): void
    {
        $admin = $this->admin();
        $manager = Role::where('slug', 'manager')->first();

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHas('error');
        $this->assertNotNull($admin->fresh());
        $this->actingAs($admin)->post(route('admin.users.toggle', $admin))->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);
        $this->actingAs($admin)->put(route('admin.users.update', $admin), ['name' => $admin->name, 'email' => $admin->email, 'role_id' => $manager->id, 'is_active' => 1])->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->isSuperAdmin());

        // another user with users.manage cannot delete/demote the last super admin
        $role = Role::create(['name' => 'UM', 'slug' => 'um']);
        $role->permissions()->attach(Permission::where('slug', 'users.manage')->value('id'));
        $um = User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($um)->delete(route('admin.users.destroy', $admin))->assertSessionHas('error');
        $this->actingAs($um)->post(route('admin.users.toggle', $admin))->assertSessionHas('error');
        $this->assertNotNull($admin->fresh());

        // normal staff CRUD works
        $this->actingAs($admin)->post(route('admin.users.store'), ['name' => 'Sam', 'email' => 'sam@x.test', 'role_id' => $manager->id, 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1', 'is_active' => 1])->assertRedirect(route('admin.users.index'));
        $sam = User::where('email', 'sam@x.test')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.users.toggle', $sam))->assertSessionHas('success');
        $this->assertFalse($sam->fresh()->is_active);
        $this->actingAs($admin)->post(route('admin.users.reset-password', $sam), ['password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])->assertSessionHas('success');
        $this->assertTrue(\Hash::check('brand-new-pass', $sam->fresh()->password));
        $this->actingAs($admin)->delete(route('admin.users.destroy', $sam))->assertRedirect();
        $this->assertNull(User::find($sam->id));
    }

    public function test_settings_save_and_secret_not_leaked(): void
    {
        $admin = $this->admin();
        $payload = ['site_name' => 'Apex Test', 'currency_symbol' => '৳', 'tax_percent' => 5, 'delivery_charge_dhaka' => 70, 'delivery_charge_outside' => 130,
            'free_delivery_threshold' => 0, 'low_stock_threshold' => 4, 'service_slot_capacity' => 2, 'emi_default_rate' => 10, 'emi_max_tenure' => 36, 'emi_default_down_payment' => 15,
            'sslcommerz_store_id' => 'store1', 'sslcommerz_store_password' => 'TOP-SECRET-PW', 'service_closed_days' => ['friday', 'sunday'], 'payment_cod_enabled' => 1];
        $this->actingAs($admin)->put(route('admin.settings.update'), $payload)->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('Apex Test', setting('site_name'));
        $this->assertSame('friday,sunday', setting('service_closed_days'));
        $stored = \App\Models\Setting::where('key', 'sslcommerz_store_password')->value('value');
        $this->assertNotSame('TOP-SECRET-PW', $stored);
        $this->assertSame('TOP-SECRET-PW', app(\App\Services\SettingsService::class)->secret('sslcommerz_store_password'));

        $html = $this->actingAs($admin)->get(route('admin.settings.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('TOP-SECRET-PW', $html);
        $this->assertStringNotContainsString($stored, $html);
        $this->assertStringContainsString('Apex Test', $html);

        // blank password keeps existing secret
        $this->actingAs($admin)->put(route('admin.settings.update'), $payload + ['sslcommerz_store_password' => ''])->assertSessionHasNoErrors();
        $this->assertSame('TOP-SECRET-PW', app(\App\Services\SettingsService::class)->secret('sslcommerz_store_password'));

        $this->actingAs($admin)->put(route('admin.settings.update'), ['site_name' => '', 'tax_percent' => 'abc'])->assertSessionHasErrors(['site_name', 'tax_percent']);
    }

    public function test_setting_helper_falls_back_to_config_defaults(): void
    {
        $this->assertSame('Apex Motors', setting('site_name'));
        $this->assertSame('5', setting('low_stock_threshold'));
        $this->assertSame('x', setting('unknown_key', 'x'));
    }

    public function test_banner_upload_and_crud(): void
    {
        Storage::fake('public');
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.banners.store'), [
            'title' => 'Hero', 'cta_text' => 'Shop', 'cta_url' => '/bikes', 'sort' => 1, 'is_active' => 1,
            'image' => UploadedFile::fake()->image('hero.jpg', 1600, 800),
        ])->assertRedirect(route('admin.banners.index'));
        $banner = Banner::firstOrFail();
        Storage::disk('public')->assertExists($banner->image);

        $this->actingAs($admin)->post(route('admin.banners.store'), ['title' => 'No image'])->assertSessionHasErrors('image');
        $this->actingAs($admin)->post(route('admin.banners.store'), ['title' => 'Bad', 'cta_url' => 'javascript:alert(1)', 'image' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasErrors('cta_url');

        $old = $banner->image;
        $this->actingAs($admin)->put(route('admin.banners.update', $banner), ['title' => 'Hero 2', 'is_active' => 0, 'image' => UploadedFile::fake()->image('new.png')])->assertRedirect();
        Storage::disk('public')->assertMissing($old);
        $this->assertFalse($banner->fresh()->is_active);

        $this->actingAs($admin)->delete(route('admin.banners.destroy', $banner))->assertRedirect();
        $this->assertSame(0, Banner::count());
    }

    public function test_page_body_is_sanitized_and_core_pages_protected(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post(route('admin.pages.store'), ['title' => 'Warranty', 'body' => '<p onclick="x()">Hi</p><script>alert(1)</script><a href="javascript:alert(2)">bad</a><img src=x onerror=alert(3)><iframe src="//e"></iframe><strong>ok</strong>'])->assertRedirect();
        $page = Page::where('slug', 'warranty')->firstOrFail();
        foreach (['<script', 'onclick', 'onerror', 'javascript:', '<iframe', 'alert(1)'] as $bad) {
            $this->assertStringNotContainsString($bad, $page->body);
        }
        $this->assertStringContainsString('<strong>ok</strong>', $page->body);

        $about = Page::create(['slug' => 'about', 'title' => 'About', 'body' => '']);
        $this->actingAs($admin)->delete(route('admin.pages.destroy', $about))->assertSessionHas('error');
        $this->actingAs($admin)->put(route('admin.pages.update', $about), ['title' => 'About us', 'slug' => 'changed', 'body' => '<h2>Hi</h2>'])->assertRedirect();
        $this->assertSame('about', $about->fresh()->slug);

        $this->assertSame('<a href="https://x.test" rel="noopener noreferrer nofollow" target="_blank">l</a>', HtmlSanitizer::clean('<a href="https://x.test" style="x">l</a>'));
    }

    public function test_faq_ordering_and_contact_messages(): void
    {
        $admin = $this->admin();
        $a = Faq::create(['question' => 'A', 'answer' => 'a', 'sort' => 1, 'is_active' => true]);
        $b = Faq::create(['question' => 'B', 'answer' => 'b', 'sort' => 1, 'is_active' => true]);
        $this->actingAs($admin)->post(route('admin.faqs.move', [$b, 'up']))->assertRedirect();
        $this->assertSame(['B', 'A'], Faq::orderBy('sort')->pluck('question')->all());
        $this->actingAs($admin)->post(route('admin.faqs.store'), ['question' => 'C', 'answer' => 'c', 'is_active' => 1])->assertRedirect();
        $this->assertSame(3, Faq::count());

        $m = ContactMessage::create(['name' => 'N', 'email' => 'n@x.test', 'subject' => 'S', 'message' => 'M']);
        $this->actingAs($admin)->get(route('admin.contact-messages.index', ['status' => 'unread']))->assertSee('n@x.test');
        $this->actingAs($admin)->get(route('admin.contact-messages.show', $m))->assertOk()->assertSee('mailto:n@x.test', false);
        $this->assertNotNull($m->fresh()->read_at);
        $this->actingAs($admin)->post(route('admin.contact-messages.handled', $m))->assertRedirect();
        $this->assertNotNull($m->fresh()->handled_at);
        $this->actingAs($admin)->delete(route('admin.contact-messages.destroy', $m))->assertRedirect();
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_notifications_center_and_broadcast(): void
    {
        $admin = $this->admin();
        $customers = User::factory()->count(2)->create(['role_id' => Role::where('slug', 'customer')->value('id')]);
        $mine = Notification::create(['user_id' => $admin->id, 'type' => 'info', 'title' => 'Mine']);
        $other = Notification::create(['user_id' => $customers[0]->id, 'type' => 'info', 'title' => 'Theirs']);

        $this->actingAs($admin)->get(route('admin.notifications.index', ['unread' => 1]))->assertSee('Mine')->assertDontSee('Theirs');
        $this->actingAs($admin)->post(route('admin.notifications.read', $other))->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.notifications.destroy', $other))->assertForbidden();
        $this->actingAs($admin)->postJson(route('admin.notifications.read-all'))->assertOk();
        $this->assertNotNull($mine->fresh()->read_at);
        $this->assertNull($other->fresh()->read_at);

        $this->actingAs($admin)->post(route('admin.notifications.broadcast'), ['audience' => 'all', 'title' => 'Sale!', 'body' => 'Big sale'])->assertSessionHas('success');
        $this->assertSame(2, Notification::where('title', 'Sale!')->count());
        $this->actingAs($admin)->post(route('admin.notifications.broadcast'), ['audience' => 'one', 'email' => $customers[0]->email, 'title' => 'Hi you'])->assertSessionHas('success');
        $this->assertSame(1, Notification::where('title', 'Hi you')->count());
        $this->actingAs($admin)->post(route('admin.notifications.broadcast'), ['audience' => 'one', 'email' => 'nobody@x.test', 'title' => 'X'])->assertSessionHasErrors('email');

        // broadcast is queued via a job
        \Queue::fake();
        $this->actingAs($admin)->post(route('admin.notifications.broadcast'), ['audience' => 'all', 'title' => 'Queued'])->assertSessionHas('success');
        \Queue::assertPushed(BroadcastNotification::class);

        // a role without notifications.manage cannot broadcast
        $this->actingAs($this->userWithRole('workshop'))->post(route('admin.notifications.broadcast'), ['audience' => 'all', 'title' => 'x'])->assertForbidden();
    }

    public function test_audit_log_filters(): void
    {
        $admin = $this->admin();
        AuditLog::create(['user_id' => $admin->id, 'action' => 'banner.created', 'changes' => ['x' => 1]]);
        AuditLog::create(['user_id' => $admin->id, 'action' => 'faq.deleted']);
        $this->actingAs($admin)->get(route('admin.audit-logs.index', ['action' => 'banner']))->assertSee('banner.created')->assertDontSee('faq.deleted');
    }
}
