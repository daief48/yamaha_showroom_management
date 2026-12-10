<?php
// routes/modules/service.php — Service Center (public + booking).
use App\Http\Controllers\Storefront\ServiceBookingController;
use App\Http\Controllers\Storefront\ServiceController;
use Illuminate\Support\Facades\Route;

Route::get('/service', [ServiceController::class, 'index'])->name('service.index');
Route::get('/service/packages', [ServiceController::class, 'packages'])->name('service.packages');
Route::get('/service/slots', [ServiceBookingController::class, 'slots'])->name('service.slots');

Route::middleware('auth')->group(function () {
    Route::get('/service/book', [ServiceBookingController::class, 'create'])->name('service.book');
    Route::post('/service/book', [ServiceBookingController::class, 'store'])->middleware('throttle:20,1,service.book.store')->name('service.book.store');
});

// must stay last: catches /service/{slug}
Route::get('/service/{service}', [ServiceController::class, 'show'])->name('service.show');
