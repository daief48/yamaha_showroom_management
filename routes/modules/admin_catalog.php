<?php
// routes/modules/admin_catalog.php — admin catalog, inventory, dashboard, test rides, bike bookings.
use App\Http\Controllers\Admin\BikeBookingController;
use App\Http\Controllers\Admin\BikeCategoryController;
use App\Http\Controllers\Admin\BikeController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\ProductCategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\TestRideController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(['auth:admin', 'admin'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::middleware('permission:bikes.manage')->group(function () {
        Route::delete('bikes/{bike}/images/{image}', [BikeController::class, 'destroyImage'])->name('bikes.images.destroy')->whereNumber('image');
        Route::resource('bikes', BikeController::class)->except('show');
    });

    Route::middleware('permission:brands.manage')->resource('brands', BrandController::class)->except('show');

    Route::middleware('permission:categories.manage')->group(function () {
        Route::resource('bike-categories', BikeCategoryController::class)->except('show')->parameters(['bike-categories' => 'bikeCategory']);
        Route::resource('product-categories', ProductCategoryController::class)->except('show')->parameters(['product-categories' => 'productCategory']);
    });

    Route::middleware('permission:parts.manage')->group(function () {
        Route::delete('products/{product}/images/{image}', [ProductController::class, 'destroyImage'])->name('products.images.destroy')->whereNumber('image');
        Route::resource('products', ProductController::class)->except('show');
    });

    Route::middleware('permission:inventory.manage')->prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [InventoryController::class, 'index'])->name('index');
        Route::get('transactions', [InventoryController::class, 'transactions'])->name('transactions');
        Route::get('transactions/export', [InventoryController::class, 'export'])->name('export');
        Route::post('{type}/{id}/adjust', [InventoryController::class, 'adjust'])->whereIn('type', ['product', 'bike'])->whereNumber('id')->name('adjust');
    });

    Route::middleware('permission:testrides.manage')->group(function () {
        Route::get('test-rides', [TestRideController::class, 'index'])->name('test-rides.index');
        Route::get('test-rides/{testRide}', [TestRideController::class, 'show'])->name('test-rides.show')->whereNumber('testRide');
        Route::patch('test-rides/{testRide}/status', [TestRideController::class, 'updateStatus'])->name('test-rides.status')->whereNumber('testRide');
    });

    Route::middleware('permission:bookings.manage')->group(function () {
        Route::get('bike-bookings', [BikeBookingController::class, 'index'])->name('bike-bookings.index');
        Route::get('bike-bookings/{bikeBooking}', [BikeBookingController::class, 'show'])->name('bike-bookings.show');
        Route::get('bike-bookings/{bikeBooking}/invoice', [BikeBookingController::class, 'invoice'])->name('bike-bookings.invoice');
        Route::patch('bike-bookings/{bikeBooking}/status', [BikeBookingController::class, 'updateStatus'])->name('bike-bookings.status');
    });
});
