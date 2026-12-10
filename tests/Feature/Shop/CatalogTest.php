<?php

namespace Tests\Feature\Shop;

use App\Models\Bike;
use App\Models\Brand;
use App\Models\ProductCategory;
use App\Models\Review;
use App\Models\User;

class CatalogTest extends ShopTestCase
{
    public function test_index_renders_and_empty_state(): void
    {
        $this->get('/parts')->assertOk()->assertSee('No parts found');
        $this->product(['name' => 'Alpha Helmet']);
        $this->get('/parts')->assertOk()->assertSee('Alpha Helmet');
    }

    public function test_filters(): void
    {
        $root = ProductCategory::factory()->create(['name' => 'Brakes']);
        $child = ProductCategory::factory()->create(['name' => 'Pads', 'parent_id' => $root->id]);
        $brand = Brand::factory()->create(['name' => 'Brembo']);
        $a = $this->product(['name' => 'Pad Alpha', 'product_category_id' => $child->id, 'brand_id' => $brand->id, 'price' => 1000, 'stock' => 5]);
        $b = $this->product(['name' => 'Chain Beta', 'price' => 5000, 'discount_price' => 2000, 'stock' => 0]);
        $hidden = $this->product(['name' => 'Hidden Gamma', 'is_active' => false]);
        $bike = Bike::factory()->create();
        $a->compatibleBikes()->attach($bike->id);
        Review::factory()->create(['reviewable_type' => 'product', 'reviewable_id' => $a->id, 'rating' => 5, 'is_approved' => true]);

        $this->get('/parts?category='.$root->slug)->assertSee('Pad Alpha')->assertDontSee('Chain Beta');   // nested category
        $this->get('/parts?brand='.$brand->slug)->assertSee('Pad Alpha')->assertDontSee('Chain Beta');
        $this->get('/parts?bike='.$bike->slug)->assertSee('Pad Alpha')->assertDontSee('Chain Beta');
        $this->get('/parts?search=Beta')->assertSee('Chain Beta')->assertDontSee('Pad Alpha');
    }

    public function test_price_stock_rating_and_sort_filters(): void
    {
        $a = $this->product(['name' => 'Pad Alpha', 'price' => 1000, 'stock' => 5]);
        $b = $this->product(['name' => 'Chain Beta', 'price' => 5000, 'discount_price' => 2000, 'stock' => 0]);
        Review::factory()->create(['reviewable_type' => 'product', 'reviewable_id' => $a->id, 'rating' => 5, 'is_approved' => true]);
        $this->get('/parts?price_max=1500')->assertSee('Pad Alpha')->assertDontSee('Chain Beta');
        $this->get('/parts?price_min=1500&price_max=2500')->assertSee('Chain Beta')->assertDontSee('Pad Alpha'); // uses discounted price
        $this->get('/parts?in_stock=1')->assertSee('Pad Alpha')->assertDontSee('Chain Beta');
        $this->get('/parts?rating=4')->assertSee('Pad Alpha')->assertDontSee('Chain Beta');
        foreach (['newest', 'popular', 'price_asc', 'price_desc', 'rating', 'name'] as $sort) {
            $this->get('/parts?sort='.$sort)->assertOk();
        }
        $this->get('/parts?sort=price_asc')->assertSeeInOrder(['Pad Alpha', 'Chain Beta']);
    }

    public function test_product_page_and_review_flow(): void
    {
        $p = $this->product(['name' => 'Gamma Chain', 'stock' => 2, 'low_stock_threshold' => 5]);
        $this->get('/parts/'.$p->slug)->assertOk()->assertSee('Gamma Chain')->assertSee('Hurry')->assertSee('Sign in');
        $this->get('/parts/nope')->assertNotFound();
        $this->product(['name' => 'Off', 'is_active' => false]);
        $this->get('/parts/'.\App\Models\Product::where('name', 'Off')->first()->slug)->assertNotFound();

        $this->post(route('parts.reviews.store', $p), ['rating' => 5, 'body' => 'Great'])->assertRedirect(route('login'));
        $u = User::factory()->create();
        $this->actingAs($u)->post(route('parts.reviews.store', $p), ['rating' => 9, 'body' => ''])->assertSessionHasErrors(['rating', 'body']);
        $this->actingAs($u)->post(route('parts.reviews.store', $p), ['rating' => 5, 'body' => 'Lasts long'])->assertSessionHas('success');
        $this->actingAs($u)->post(route('parts.reviews.store', $p), ['rating' => 4, 'body' => 'Again again'])->assertSessionHas('error');
        $this->assertSame(1, $p->reviews()->count());
        $this->actingAs($u)->get('/parts/'.$p->slug)->assertDontSee('Lasts long')->assertSee('awaiting approval');
        $p->reviews()->update(['is_approved' => true]);
        $this->get('/parts/'.$p->slug)->assertSee('Lasts long');
    }

    public function test_out_of_stock_state(): void
    {
        $p = $this->product(['stock' => 0]);
        $this->get('/parts/'.$p->slug)->assertOk()->assertSee('Out of stock')->assertSee('Currently unavailable');
    }
}
