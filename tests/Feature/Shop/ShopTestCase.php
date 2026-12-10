<?php

namespace Tests\Feature\Shop;

use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class ShopTestCase extends TestCase
{
    use RefreshDatabase;

    protected function product(array $attrs = []): Product
    {
        return Product::factory()->create($attrs + ['price' => 1000, 'discount_price' => null, 'stock' => 10, 'is_active' => true]);
    }

    /** Put items in the user's cart: [[product, qty], ...] */
    protected function fillCart(User $user, array $items): void
    {
        $cart = \App\Models\Cart::firstOrCreate(['user_id' => $user->id]);
        foreach ($items as [$p, $q]) {
            $cart->items()->create(['product_id' => $p->id, 'quantity' => $q, 'unit_price' => $p->final_price]);
        }
    }

    protected function addressPayload(array $over = []): array
    {
        return $over + [
            'name' => 'Rahim Uddin', 'phone' => '01712345678', 'address_line' => 'House 1, Road 2', 'city' => 'Dhanmondi',
            'district' => 'Dhaka', 'postcode' => '1205', 'payment_method' => 'cod',
        ];
    }

    /** Keep one guest session id across requests (the test client has no cookie jar). */
    protected function guestSession(): static
    {
        return $this->withCredentials()->withCookie(config('session.cookie'), str_repeat('a', 40));
    }

    protected function configureGateway(): void
    {
        config(['payment.sslcommerz.store_id' => 'testbox', 'payment.sslcommerz.store_password' => 'testbox@ssl', 'payment.sslcommerz.sandbox' => true]);
    }
}
