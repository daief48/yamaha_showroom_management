<?php

namespace App\Http\Controllers\Storefront;

use App\Exceptions\ShopException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\AddToCartRequest;
use App\Http\Requests\Shop\ApplyCouponRequest;
use App\Http\Requests\Shop\DeliveryEstimateRequest;
use App\Http\Requests\Shop\UpdateCartItemRequest;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\CartService;
use App\Services\DeliveryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(private CartService $carts)
    {
    }

    public function index(): View
    {
        $summary = $this->carts->summary();

        return view('shop.cart', ['s' => $summary, 'districts' => DeliveryService::DISTRICTS, 'district' => session(CartService::DISTRICT_SESSION_KEY)]);
    }

    public function add(AddToCartRequest $request): JsonResponse|RedirectResponse
    {
        try {
            $product = Product::findOrFail($request->integer('id'));
            $this->carts->add($product, $request->integer('qty', 1) ?: 1);
        } catch (ShopException $e) {
            return $this->fail($request, $e->getMessage());
        }
        $msg = "{$product->name} added to cart.";

        return $request->expectsJson()
            ? response()->json(['count' => $this->carts->count(), 'message' => $msg])
            : back()->with('success', $msg);
    }

    public function mini(): JsonResponse
    {
        return response()->json($this->carts->mini());
    }

    public function update(UpdateCartItemRequest $request, CartItem $item): JsonResponse|RedirectResponse
    {
        try {
            $this->carts->update($item, $request->integer('qty'));
        } catch (ShopException $e) {
            return $this->fail($request, $e->getMessage());
        }

        return $this->done($request, 'Cart updated.');
    }

    public function destroy(Request $request, CartItem $item): JsonResponse|RedirectResponse
    {
        $this->carts->remove($item);

        return $this->done($request, 'Item removed.');
    }

    public function applyCoupon(ApplyCouponRequest $request): JsonResponse|RedirectResponse
    {
        try {
            $coupon = $this->carts->applyCoupon($request->string('code'));
        } catch (ShopException $e) {
            return $this->fail($request, $e->getMessage());
        }

        return $this->done($request, "Coupon {$coupon->code} applied.");
    }

    public function removeCoupon(Request $request): JsonResponse|RedirectResponse
    {
        $this->carts->removeCoupon();

        return $this->done($request, 'Coupon removed.');
    }

    public function delivery(DeliveryEstimateRequest $request): JsonResponse|RedirectResponse
    {
        session([CartService::DISTRICT_SESSION_KEY => $request->string('district')->toString()]);

        return $this->done($request, 'Delivery estimate updated.');
    }

    private function done(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            $s = $this->carts->summary();

            return response()->json(['message' => $message, 'count' => $s['count'], 'subtotal' => $s['subtotal'], 'discount' => $s['discount'],
                'delivery' => $s['delivery_charge'], 'total' => $s['total'], 'total_formatted' => money($s['total'])]);
        }

        return redirect()->route('cart.index')->with('success', $message);
    }

    private function fail(Request $request, string $message): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message, 'count' => $this->carts->count()], 422)
            : back()->with('error', $message);
    }
}
