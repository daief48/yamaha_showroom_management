<?php
// routes/modules/customer.php — customer area.
use App\Http\Controllers\Customer\AddressController;
use App\Http\Controllers\Customer\DashboardController;
use App\Http\Controllers\Customer\GarageController;
use App\Http\Controllers\Customer\MyActivityController;
use App\Http\Controllers\Customer\MyReviewController;
use App\Http\Controllers\Customer\MyServiceController;
use App\Http\Controllers\Customer\NotificationController;
use App\Http\Controllers\Customer\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'customer'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('customer.dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('customer.profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('customer.profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('customer.profile.password');

    Route::resource('addresses', AddressController::class)->except('show');
    Route::patch('/addresses/{address}/default', [AddressController::class, 'makeDefault'])->name('addresses.default');

    Route::resource('garage', GarageController::class);

    Route::prefix('my')->group(function () {
        Route::get('/orders', [MyActivityController::class, 'orders'])->name('customer.orders.index');
        Route::get('/bike-bookings', [MyActivityController::class, 'bikeBookings'])->name('customer.bike-bookings.index');
        Route::patch('/bike-bookings/{booking}/cancel', [MyActivityController::class, 'cancelBikeBooking'])->name('customer.bike-bookings.cancel');
        Route::get('/bike-bookings/{booking}/invoice', [MyActivityController::class, 'bikeBookingInvoice'])->name('customer.bike-bookings.invoice');
        Route::get('/test-rides', [MyActivityController::class, 'testRides'])->name('customer.test-rides.index');

        Route::get('/services', [MyServiceController::class, 'index'])->name('customer.services.index');
        Route::get('/services/{booking}', [MyServiceController::class, 'show'])->name('customer.services.show');
        Route::patch('/services/{booking}/cancel', [MyServiceController::class, 'cancel'])->name('customer.services.cancel');
        Route::get('/service-history', [MyServiceController::class, 'history'])->name('customer.service-history');

        Route::get('/reviews', [MyReviewController::class, 'index'])->name('customer.reviews.index');
        Route::get('/reviews/{review}/edit', [MyReviewController::class, 'edit'])->name('customer.reviews.edit');
        Route::put('/reviews/{review}', [MyReviewController::class, 'update'])->name('customer.reviews.update');
        Route::delete('/reviews/{review}', [MyReviewController::class, 'destroy'])->name('customer.reviews.destroy');

        Route::get('/notifications', [NotificationController::class, 'index'])->name('customer.notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('customer.notifications.read-all');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('customer.notifications.read');
    });
});
