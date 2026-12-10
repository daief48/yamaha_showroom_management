<?php
// routes/modules/shop.php — spare parts shop, cart, checkout, orders, payments.
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\InvoiceController;
use App\Http\Controllers\Storefront\OrderTrackingController;
use App\Http\Controllers\Storefront\PaymentController;
use App\Http\Controllers\Storefront\ProductController;
use Illuminate\Support\Facades\Route;

// Catalog
Route::get('/parts', [ProductController::class, 'index'])->name('parts.index');
Route::get('/parts/{product}', [ProductController::class, 'show'])->name('parts.show');
Route::post('/parts/{product}/reviews', [ProductController::class, 'storeReview'])->middleware(['auth', 'throttle:10,1,parts.reviews.store'])->name('parts.reviews.store');

// Cart (guests allowed: session cart)
Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::get('/cart/mini', [CartController::class, 'mini'])->name('cart.mini');
Route::post('/cart/add', [CartController::class, 'add'])->middleware('throttle:60,1,cart.add')->name('cart.add');
Route::patch('/cart/items/{item}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/items/{item}', [CartController::class, 'destroy'])->name('cart.destroy');
Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->middleware('throttle:20,1,cart.coupon.apply')->name('cart.coupon.apply');
Route::delete('/cart/coupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');
Route::post('/cart/delivery', [CartController::class, 'delivery'])->name('cart.delivery');

// Checkout (auth)
Route::middleware('auth')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1,checkout.store')->name('checkout.store');

    Route::redirect('/orders', '/my/orders')->name('orders.index');
});

// Order tracking (public) — must precede /orders/{order}
Route::get('/orders/track', [OrderTrackingController::class, 'track'])->name('orders.track');
Route::post('/orders/track', [OrderTrackingController::class, 'lookup'])->middleware('throttle:10,1,orders.track.lookup')->name('orders.track.lookup');

Route::middleware('auth')->group(function () {
    Route::get('/orders/{order}', [OrderTrackingController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/cancel', [OrderTrackingController::class, 'cancel'])->name('orders.cancel');
    Route::post('/orders/{order}/pay', [OrderTrackingController::class, 'retryPayment'])->middleware('throttle:10,1,orders.pay')->name('orders.pay');
    Route::get('/orders/{order}/invoice', [InvoiceController::class, 'download'])->name('orders.invoice');
});

// Payment gateway callbacks (CSRF-exempt in bootstrap/app.php; verified server-side)
Route::match(['get', 'post'], '/payment/success', [PaymentController::class, 'success'])->name('payment.success');
Route::match(['get', 'post'], '/payment/fail', [PaymentController::class, 'fail'])->name('payment.fail');
Route::match(['get', 'post'], '/payment/cancel', [PaymentController::class, 'cancel'])->name('payment.cancel');
Route::post('/payment/ipn', [PaymentController::class, 'ipn'])->name('payment.ipn');
