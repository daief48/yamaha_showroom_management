<?php
// routes/modules/storefront.php — owned by a module agent.
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\SeoController;
use App\Http\Controllers\Storefront\StaticPageController;
use Illuminate\Support\Facades\Route;

// Crawler endpoints (served by Laravel — no static files shadow these paths).
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about', [StaticPageController::class, 'about'])->name('about');
Route::get('/contact', [StaticPageController::class, 'contact'])->name('contact');
Route::post('/contact', [StaticPageController::class, 'sendContact'])->middleware('throttle:6,1,contact.send')->name('contact.send');
Route::get('/faq', [StaticPageController::class, 'faq'])->name('faq');
Route::get('/terms', fn () => app(\App\Http\Controllers\Storefront\CmsPageController::class)->show('terms'))->name('terms');
Route::get('/privacy', fn () => app(\App\Http\Controllers\Storefront\CmsPageController::class)->show('privacy'))->name('privacy');
Route::get('/pages/{slug}', [\App\Http\Controllers\Storefront\CmsPageController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('pages.show');

// --- storefront module routes below ---

use App\Http\Controllers\Storefront\BikeBookingController;
use App\Http\Controllers\Storefront\BikeController;
use App\Http\Controllers\Storefront\CompareController;
use App\Http\Controllers\Storefront\TestRideController;
use App\Http\Controllers\Storefront\WishlistController;

// Bikes
Route::get('/bikes', [BikeController::class, 'index'])->name('bikes.index');
Route::get('/bikes/{bike:slug}', [BikeController::class, 'show'])->name('bikes.show');
Route::post('/bikes/{bike:slug}/emi', [BikeController::class, 'emi'])->middleware('throttle:60,1,bikes.emi')->name('bikes.emi');
Route::post('/bikes/{bike:slug}/book', [BikeBookingController::class, 'store'])->middleware(['auth', 'throttle:10,1,bikes.book'])->name('bikes.book');
Route::post('/bikes/{bike:slug}/reviews', [BikeController::class, 'review'])->middleware(['auth', 'throttle:10,1,bikes.reviews.store'])->name('bikes.reviews.store');

// Compare (session based)
Route::get('/compare', [CompareController::class, 'index'])->name('compare.index');
Route::get('/compare/state', [CompareController::class, 'state'])->name('compare.state');
Route::delete('/compare', [CompareController::class, 'clear'])->name('compare.clear');
Route::post('/compare/{bike:slug}', [CompareController::class, 'add'])->name('compare.add');
Route::delete('/compare/{bike:slug}', [CompareController::class, 'remove'])->name('compare.remove');

// Wishlist
Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
Route::get('/wishlist', [WishlistController::class, 'index'])->middleware('auth')->name('wishlist.index');

// Test ride
Route::get('/test-ride', [TestRideController::class, 'index'])->name('test-ride.index');
Route::post('/test-ride', [TestRideController::class, 'store'])->middleware(['auth', 'throttle:10,1,test-ride.store'])->name('test-ride.store');
Route::delete('/test-ride/{testRide}', [TestRideController::class, 'destroy'])->middleware('auth')->name('test-ride.destroy');
