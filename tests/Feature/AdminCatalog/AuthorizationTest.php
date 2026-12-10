<?php

namespace Tests\Feature\AdminCatalog;

use App\Models\User;

class AuthorizationTest extends AdminCatalogTestCase
{
    public function test_guest_redirected_and_customer_forbidden(): void
    {
        $this->get('/admin/bikes')->assertRedirect('/login');
        $customer = User::factory()->customer()->create();
        foreach (['/admin', '/admin/bikes', '/admin/brands', '/admin/products', '/admin/inventory', '/admin/test-rides', '/admin/bike-bookings', '/admin/bike-categories', '/admin/product-categories'] as $url) {
            $this->actingAs($customer)->get($url)->assertForbidden();
        }
    }

    public function test_workshop_role_cannot_manage_bikes_but_sees_welcome(): void
    {
        $workshop = User::factory()->role('workshop')->create();
        $this->actingAs($workshop)->get('/admin/bikes')->assertForbidden();
        $this->actingAs($workshop)->post('/admin/bikes', [])->assertForbidden();
        $this->actingAs($workshop)->get('/admin/brands')->assertForbidden();
        // a staff role without dashboard.view gets the minimal welcome page
        $bare = User::factory()->role('bare_staff')->create();
        $this->actingAs($bare)->get('/admin')->assertOk()->assertSee('Welcome');
    }
}
