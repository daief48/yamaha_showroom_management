<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Bike;
use App\Models\Brand;
use App\Models\BikeCategory;
use App\Models\Product;
use App\Models\GoogleReview;
use App\Models\Review;
use App\Models\Service;
use App\Models\Video;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function index()
    {
        $data = [
            'banners' => $this->safe('banners', fn () => Banner::active()->limit(5)->get()),
            'featuredBikes' => $this->safe('bikes', fn () => Bike::active()->featured()->with('brand')->latest()->limit(10)->get()),
            'brands' => $this->safe('brands', fn () => Brand::where('is_active', true)->orderBy('name')->get()),
            'categories' => $this->safe('bike_categories', fn () => BikeCategory::active()->withCount('bikes')->orderBy('sort')->limit(4)->get()),
            'featuredParts' => $this->safe('products', fn () => Product::active()->featured()->with('brand')->latest()->limit(8)->get()),
            'packages' => $this->safe('services', fn () => Service::where('is_active', true)->where('is_package', true)->orderBy('base_price')->limit(3)->get()),
            'reviews' => $this->safe('reviews', fn () => Review::approved()->where('rating', '>=', 4)->whereNotNull('body')->with('user')->latest()->limit(9)->get()),
            'googleReviews' => $this->safe('google_reviews', fn () => GoogleReview::active()->limit(12)->get()),
            'videos' => $this->safe('videos', fn () => Video::active()->limit(6)->get()),
            'stats' => $this->stats(),
        ];

        // Fallback: if no bike is flagged featured, show latest active bikes.
        if ($data['featuredBikes']->isEmpty()) {
            $data['featuredBikes'] = $this->safe('bikes', fn () => Bike::active()->with('brand')->latest()->limit(8)->get());
        }

        return view('storefront.home', $data);
    }

    private function safe(string $table, \Closure $q): Collection
    {
        try {
            return Schema::hasTable($table) ? $q() : collect();
        } catch (\Throwable $e) {
            report($e);

            return collect();
        }
    }

    private function stats(): array
    {
        $count = function (string $table, \Closure $q, int $floor) {
            try {
                return Schema::hasTable($table) ? max((int) $q(), $floor) : $floor;
            } catch (\Throwable) {
                return $floor;
            }
        };

        // Marketing-style baselines (showroom heritage) + live counts so the numbers only ever go up.
        return [
            'bikes_sold' => $count('bike_bookings', fn () => \App\Models\BikeBooking::count() + 2400, 2400),
            'riders' => $count('users', fn () => \App\Models\User::count() + 1800, 1800),
            'service_jobs' => $count('service_bookings', fn () => \App\Models\ServiceBooking::count() + 5200, 5200),
            'years' => max(1, (int) now()->year - (int) setting('established_year', 2008)),
        ];
    }
}
