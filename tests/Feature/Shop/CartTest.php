<?php

namespace Tests\Feature\Shop;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Auth\Events\Login;

class CartTest extends ShopTestCase
{
    public function test_guest_add_json_mini_and_count(): void
    {
        $this->guestSession();
        $p = $this->product(['price' => 1000, 'discount_price' => 900, 'stock' => 5]);
        $this->postJson('/cart/add', ['id' => $p->id, 'type' => 'product', 'qty' => 2])->assertOk()->assertJson(['count' => 2])->assertJsonStructure(['message']);
        $this->postJson('/cart/add', ['id' => $p->id, 'qty' => 1])->assertJson(['count' => 3]);
        $this->getJson('/cart/mini')->assertOk()->assertJson(['count' => 3, 'subtotal_formatted' => '৳2,700'])
            ->assertJsonPath('items.0.qty', 3)->assertJsonPath('items.0.price_formatted', '৳900')->assertJsonPath('items.0.line_total_formatted', '৳2,700')
            ->assertJsonStructure(['items' => [['id', 'name', 'image', 'url', 'qty', 'price_formatted', 'line_total_formatted']]]);
    }

    public function test_add_validates_stock_and_input(): void
    {
        $this->guestSession();
        $p = $this->product(['stock' => 2]);
        $out = $this->product(['stock' => 0]);
        $off = $this->product(['is_active' => false]);
        $this->postJson('/cart/add', ['id' => $p->id, 'qty' => 3])->assertStatus(422);
        $this->postJson('/cart/add', ['id' => $out->id])->assertStatus(422);
        $this->postJson('/cart/add', ['id' => $off->id])->assertStatus(422);
        $this->postJson('/cart/add', ['id' => 99999])->assertStatus(422);
        $this->postJson('/cart/add', ['id' => $p->id, 'qty' => 0])->assertStatus(422);
        $this->postJson('/cart/add', ['id' => $p->id, 'qty' => 2])->assertOk();
        $this->postJson('/cart/add', ['id' => $p->id, 'qty' => 1])->assertStatus(422); // 2 + 1 > stock
    }

    public function test_form_post_redirects_back(): void
    {
        $p = $this->product();
        $this->from('/parts')->post('/cart/add', ['id' => $p->id])->assertRedirect('/parts')->assertSessionHas('success');
    }

    public function test_update_remove_and_ownership(): void
    {
        $u = User::factory()->create();
        $p = $this->product(['stock' => 4]);
        $this->fillCart($u, [[$p, 1]]);
        $item = CartItem::first();
        $this->actingAs($u)->patch(route('cart.update', $item), ['qty' => 3])->assertRedirect(route('cart.index'));
        $this->assertSame(3, $item->fresh()->quantity);
        $this->actingAs($u)->patch(route('cart.update', $item), ['qty' => 9])->assertSessionHas('error');
        $this->assertSame(3, $item->fresh()->quantity);

        $this->actingAs(User::factory()->create())->patch(route('cart.update', $item), ['qty' => 1])->assertForbidden();
        $this->actingAs(User::factory()->create())->delete(route('cart.destroy', $item))->assertForbidden();

        $this->actingAs($u)->deleteJson(route('cart.destroy', $item))->assertOk()->assertJson(['count' => 0]);
        $this->assertSame(0, CartItem::count());
    }

    public function test_qty_zero_removes_item(): void
    {
        $u = User::factory()->create();
        $this->fillCart($u, [[$this->product(), 2]]);
        $this->actingAs($u)->patch(route('cart.update', CartItem::first()), ['qty' => 0]);
        $this->assertSame(0, CartItem::count());
    }

    public function test_cart_page_renders_empty_and_filled_and_delivery_estimate(): void
    {
        $this->get('/cart')->assertOk()->assertSee('Your cart is empty');
        $u = User::factory()->create();
        $this->fillCart($u, [[$this->product(['price' => 1000]), 1]]);
        $this->actingAs($u)->get('/cart')->assertOk()->assertSee('Order summary')->assertSee('৳1,060');
        $this->actingAs($u)->post('/cart/delivery', ['district' => 'Khulna'])->assertRedirect(route('cart.index'));
        $this->actingAs($u)->get('/cart')->assertSee('৳1,120');
        $this->actingAs($u)->post('/cart/delivery', ['district' => 'Atlantis'])->assertSessionHasErrors('district');
    }

    public function test_cart_totals_use_current_price_not_stored_price(): void
    {
        $u = User::factory()->create();
        $p = $this->product(['price' => 1000]);
        $this->fillCart($u, [[$p, 1]]);
        $p->update(['price' => 1500]);
        $this->actingAs($u);
        $this->assertSame(1500.0, app(CartService::class)->summary()['subtotal']);
    }

    public function test_merge_guest_cart_into_user_cart_service(): void
    {
        $p = $this->product(['stock' => 5]);
        $q = $this->product(['stock' => 5]);
        $u = User::factory()->create();
        $guest = Cart::create(['session_id' => 'guest-sid']);
        $guest->items()->create(['product_id' => $p->id, 'quantity' => 4, 'unit_price' => 1]);
        $guest->items()->create(['product_id' => $q->id, 'quantity' => 1, 'unit_price' => 1]);
        $this->fillCart($u, [[$p, 3]]);

        app(CartService::class)->mergeGuestCart('guest-sid', $u);

        $this->assertSame(0, Cart::where('session_id', 'guest-sid')->count());
        $mine = Cart::where('user_id', $u->id)->first();
        $this->assertSame(5, $mine->items()->where('product_id', $p->id)->first()->quantity); // 3+4 capped to stock 5
        $this->assertSame(1, $mine->items()->where('product_id', $q->id)->first()->quantity);
    }

    public function test_login_event_merges_session_cart(): void
    {
        $p = $this->product();
        $u = User::factory()->create();
        $this->startSession();
        request()->setLaravelSession(app('session.store'));
        $sid = session()->getId();
        $guest = Cart::create(['session_id' => $sid]);
        $guest->items()->create(['product_id' => $p->id, 'quantity' => 2, 'unit_price' => 1]);

        event(new Login('web', $u, false));

        $this->assertSame(2, Cart::where('user_id', $u->id)->first()->items()->first()->quantity);
        $this->assertSame(0, Cart::whereNull('user_id')->count());
    }

}
