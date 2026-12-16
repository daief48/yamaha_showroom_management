<?php

// routes/modules/admin_ops.php — Admin operations: orders, payments, delivery, services, workshop, customers, coupons, reviews.
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\CustomerBikeController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DeliveryController;
use App\Http\Controllers\Admin\MechanicController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\ReviewController;
use App\Http\Controllers\Admin\ServiceBookingController;
use App\Http\Controllers\Admin\ServiceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:admin', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Orders
    Route::middleware('permission:orders.manage')->group(function () {
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('orders/{order}/note', [OrderController::class, 'addNote'])->name('orders.note');
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
    });
    Route::post('orders/{order}/refund', [OrderController::class, 'refund'])->middleware('permission:orders.manage,payments.manage')->name('orders.refund');

    // Payments & refunds
    Route::middleware('permission:payments.manage')->group(function () {
        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/refunds', [PaymentController::class, 'refunds'])->name('payments.refunds');
        Route::post('payments/refunds/{refund}/process', [PaymentController::class, 'processRefund'])->name('payments.refunds.process');
        Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::post('payments/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');
        Route::post('payments/{payment}/mark-cod-paid', [PaymentController::class, 'markCodPaid'])->name('payments.mark-cod');
        Route::post('orders/{order}/mark-cod-paid', [PaymentController::class, 'markOrderCodPaid'])->name('orders.mark-cod');
    });

    // Delivery
    Route::middleware('permission:delivery.manage')->group(function () {
        Route::get('delivery', [DeliveryController::class, 'index'])->name('delivery.index');
        Route::post('delivery/bulk', [DeliveryController::class, 'bulk'])->name('delivery.bulk');
        Route::put('delivery/settings', [DeliveryController::class, 'settings'])->name('delivery.settings');
    });

    // Services catalogue
    Route::middleware('permission:services.manage')->group(function () {
        Route::get('services/categories', [ServiceController::class, 'categories'])->name('services.categories');
        Route::post('services/categories', [ServiceController::class, 'storeCategory'])->name('services.categories.store');
        Route::put('services/categories/{category}', [ServiceController::class, 'updateCategory'])->name('services.categories.update');
        Route::delete('services/categories/{category}', [ServiceController::class, 'destroyCategory'])->name('services.categories.destroy');
        Route::resource('services', ServiceController::class)->except(['show']);
    });

    // Service bookings
    Route::middleware('permission:bookings.manage')->prefix('service-bookings')->name('service-bookings.')->group(function () {
        Route::get('/', [ServiceBookingController::class, 'index'])->name('index');
        Route::get('schedule', [ServiceBookingController::class, 'schedule'])->name('schedule');
        Route::get('{booking}', [ServiceBookingController::class, 'show'])->name('show');
        Route::post('{booking}/confirm', [ServiceBookingController::class, 'confirm'])->name('confirm');
        Route::post('{booking}/reject', [ServiceBookingController::class, 'reject'])->name('reject');
        Route::post('{booking}/cancel', [ServiceBookingController::class, 'cancel'])->name('cancel');
        Route::post('{booking}/assign', [ServiceBookingController::class, 'assign'])->name('assign');
        Route::post('{booking}/progress', [ServiceBookingController::class, 'progress'])->name('progress');
    });

    // Mechanics
    Route::middleware('permission:mechanics.manage')->group(function () {
        Route::resource('mechanics', MechanicController::class)->except(['show']);
    });

    // Customers
    Route::middleware('permission:customers.manage')->group(function () {
        Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::get('customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::post('customers/{customer}/toggle', [CustomerController::class, 'toggle'])->name('customers.toggle');
    });

    // Customer garage
    Route::middleware('permission:garage.manage')->prefix('garage')->name('garage.')->group(function () {
        Route::get('/', [CustomerBikeController::class, 'index'])->name('index');
        Route::get('{bike}', [CustomerBikeController::class, 'show'])->name('show');
        Route::get('{bike}/edit', [CustomerBikeController::class, 'edit'])->name('edit');
        Route::put('{bike}', [CustomerBikeController::class, 'update'])->name('update');
        Route::delete('{bike}', [CustomerBikeController::class, 'destroy'])->name('destroy');
    });

    // Reviews
    Route::middleware('permission:reviews.manage')->prefix('reviews')->name('reviews.')->group(function () {
        Route::get('/', [ReviewController::class, 'index'])->name('index');
        Route::post('{review}/approve', [ReviewController::class, 'approve'])->name('approve');
        Route::post('{review}/reject', [ReviewController::class, 'reject'])->name('reject');
        Route::post('{review}/reply', [ReviewController::class, 'reply'])->name('reply');
        Route::delete('{review}', [ReviewController::class, 'destroy'])->name('destroy');
    });

    // Coupons
    Route::middleware('permission:coupons.manage')->group(function () {
        Route::post('coupons/{coupon}/toggle', [CouponController::class, 'toggle'])->name('coupons.toggle');
        Route::resource('coupons', CouponController::class)->except(['show']);
    });
});
