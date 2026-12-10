<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\StoreReviewRequest;
use App\Models\Bike;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Review;
use App\Models\Wishlist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    private const SORTS = [
        'newest' => 'Newest', 'popular' => 'Most popular', 'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low', 'rating' => 'Top rated', 'name' => 'Name A-Z',
    ];

    public function index(Request $request): View
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'string', 'max:120'],
            'brand' => ['nullable', 'string', 'max:120'], 'bike' => ['nullable', 'string', 'max:160'],
            'price_min' => ['nullable', 'numeric', 'min:0'], 'price_max' => ['nullable', 'numeric', 'min:0'],
            'rating' => ['nullable', 'integer', 'between:1,5'], 'sort' => ['nullable', 'string'],
        ]);

        $finalPrice = 'CASE WHEN discount_price IS NOT NULL AND discount_price > 0 AND discount_price < price THEN discount_price ELSE price END';
        $q = Product::query()->active()->with('brand');

        $category = null;
        if ($slug = $request->query('category')) {
            $category = ProductCategory::active()->where('slug', $slug)->first();
            if ($category) {
                $ids = [$category->id];
                $frontier = [$category->id];
                while ($frontier && count($ids) < 200) {
                    $frontier = ProductCategory::whereIn('parent_id', $frontier)->pluck('id')->all();
                    $ids = array_merge($ids, $frontier);
                }
                $q->whereIn('product_category_id', $ids);
            } else {
                $q->whereRaw('1 = 0');
            }
        }
        if ($slug = $request->query('brand')) {
            $q->whereHas('brand', fn ($b) => $b->where('slug', $slug));
        }
        if ($bikeSlug = $request->query('bike')) {
            $q->whereHas('compatibleBikes', fn ($b) => $b->where('bikes.slug', $bikeSlug));
        }
        $q->search($request->query('search'));
        if ($request->filled('price_min')) {
            $q->whereRaw("($finalPrice) >= ".(float) $request->query('price_min')); // numeric literal: bound floats compare as text on sqlite
        }
        if ($request->filled('price_max')) {
            $q->whereRaw("($finalPrice) <= ".(float) $request->query('price_max'));
        }
        if ($request->boolean('in_stock')) {
            $q->inStock();
        }
        if ($min = (int) $request->query('rating')) {
            $q->whereIn('id', Review::query()->where('reviewable_type', 'product')->where('is_approved', true)
                ->groupBy('reviewable_id')->havingRaw('AVG(rating) >= '.$min)->select('reviewable_id'));
        }

        match ($request->query('sort')) {
            'popular' => $q->orderByDesc('views'),
            'price_asc' => $q->orderByRaw("($finalPrice) asc"),
            'price_desc' => $q->orderByRaw("($finalPrice) desc"),
            'name' => $q->orderBy('name'),
            'rating' => $q->orderByDesc(Review::query()->selectRaw('COALESCE(AVG(rating),0)')->whereColumn('reviewable_id', 'products.id')
                ->where('reviewable_type', 'product')->where('is_approved', true)),
            default => $q->latest('id'),
        };

        $products = $q->paginate(12)->withQueryString();

        $wishlisted = auth()->check()
            ? Wishlist::where('user_id', auth()->id())->where('wishable_type', 'product')->whereIn('wishable_id', $products->pluck('id'))->pluck('wishable_id')->all()
            : [];

        return view('shop.index', [
            'products' => $products,
            'wishlisted' => $wishlisted,
            'categories' => ProductCategory::active()->roots()->with(['children' => fn ($c) => $c->active()->orderBy('sort')])->orderBy('sort')->get(),
            'brands' => Brand::active()->whereHas('products', fn ($p) => $p->active())->orderBy('name')->get(),
            'bikeBrands' => Brand::active()->whereHas('bikes', fn ($b) => $b->active())->with(['bikes' => fn ($b) => $b->active()->orderBy('name')])->orderBy('name')->get(),
            'sorts' => self::SORTS,
            'category' => $category,
            'priceMax' => (int) ceil((float) Product::active()->max('price') / 100) * 100,
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);
        $product->increment('views');
        $product->load(['brand', 'category', 'images', 'compatibleBikes.brand']);

        $reviews = $product->approvedReviews()->with('user:id,name')->latest()->paginate(10, ['*'], 'reviews_page')->withQueryString();
        $mine = auth()->check() ? $product->reviews()->where('user_id', auth()->id())->first() : null;

        $related = Product::active()->with('brand')->where('id', '!=', $product->id)
            ->when($product->product_category_id, fn ($q) => $q->where('product_category_id', $product->product_category_id))
            ->inStock()->inRandomOrder()->limit(4)->get();

        $wishIds = auth()->check()
            ? Wishlist::where('user_id', auth()->id())->where('wishable_type', 'product')->whereIn('wishable_id', $related->pluck('id')->push($product->id))->pluck('wishable_id')->all()
            : [];

        return view('shop.show', [
            'product' => $product, 'reviews' => $reviews, 'myReview' => $mine, 'related' => $related, 'wishlisted' => $wishIds,
            'avgRating' => $product->average_rating, 'reviewCount' => $product->approvedReviews()->count(),
            'canReview' => auth()->check() && ! $mine,
        ]);
    }

    public function storeReview(StoreReviewRequest $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);
        if ($product->reviews()->where('user_id', $request->user()->id)->exists()) {
            return back()->with('error', 'You have already reviewed this product.');
        }
        $product->reviews()->create($request->validated() + ['user_id' => $request->user()->id, 'is_approved' => filter_var(setting('auto_approve_reviews', false), FILTER_VALIDATE_BOOL)]);

        return back()->with('success', 'Thanks! Your review was submitted and will appear after approval.');
    }
}
