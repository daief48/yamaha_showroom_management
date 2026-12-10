<?php

namespace App\Http\Controllers\Storefront;

use App\Enums\BikeCondition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\EmiRequest;
use App\Http\Requests\Storefront\ReviewRequest;
use App\Models\Bike;
use App\Models\BikeCategory;
use App\Models\Brand;
use App\Models\Review;
use App\Models\Wishlist;
use App\Services\CompareService;
use App\Services\EmiCalculator;
use App\Services\NotificationService;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class BikeController extends Controller
{
    public const SORTS = [
        'newest' => 'Newest first',
        'popular' => 'Most popular',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
        'cc_desc' => 'Engine: high to low',
        'cc_asc' => 'Engine: low to high',
    ];

    public function index(Request $request, CompareService $compare)
    {
        $v = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'condition' => ['nullable', 'in:new,used'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'min_cc' => ['nullable', 'integer', 'min:0'],
            'max_cc' => ['nullable', 'integer', 'min:0'],
            'transmission' => ['nullable', 'string', 'max:50'],
            'fuel_type' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:50'],
            'year' => ['nullable', 'integer', 'min:1980', 'max:2100'],
            'availability' => ['nullable', 'in:in_stock,sold_out'],
            'sort' => ['nullable', 'in:'.implode(',', array_keys(self::SORTS))],
        ]);

        $q = Bike::active()->with('brand');
        if ($s = $v['search'] ?? null) {
            $s = str_replace(['%', '_'], ['\%', '\_'], $s);
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%")
                ->orWhere('description', 'like', "%{$s}%")
                ->orWhereHas('brand', fn ($b) => $b->where('name', 'like', "%{$s}%")));
        }
        $q->when($v['brand'] ?? null, fn ($q, $x) => $q->whereHas('brand', fn ($b) => $b->where('slug', $x)))
            ->when($v['category'] ?? null, fn ($q, $x) => $q->whereHas('category', fn ($c) => $c->where('slug', $x)))
            ->when($v['condition'] ?? null, fn ($q, $x) => $q->where('condition', $x))
            ->when(isset($v['min_price']) && $v['min_price'] !== null, fn ($q) => $q->whereRaw('COALESCE(discount_price, price) >= CAST(? AS DECIMAL(12,2))', [(float) $v['min_price']]))
            ->when(isset($v['max_price']) && $v['max_price'] !== null, fn ($q) => $q->whereRaw('COALESCE(discount_price, price) <= CAST(? AS DECIMAL(12,2))', [(float) $v['max_price']]))
            ->when(isset($v['min_cc']), fn ($q) => $q->where('engine_cc', '>=', $v['min_cc']))
            ->when(isset($v['max_cc']), fn ($q) => $q->where('engine_cc', '<=', $v['max_cc']))
            ->when($v['transmission'] ?? null, fn ($q, $x) => $q->where('transmission', $x))
            ->when($v['fuel_type'] ?? null, fn ($q, $x) => $q->where('fuel_type', $x))
            ->when($v['color'] ?? null, fn ($q, $x) => $q->where('colors', 'like', '%"'.str_replace(['%', '_', '"'], '', $x).'"%'))
            ->when($v['year'] ?? null, fn ($q, $x) => $q->where('model_year', $x))
            ->when(($v['availability'] ?? null) === 'in_stock', fn ($q) => $q->where('stock', '>', 0))
            ->when(($v['availability'] ?? null) === 'sold_out', fn ($q) => $q->where('stock', '<=', 0));

        $sort = $v['sort'] ?? 'newest';
        match ($sort) {
            'price_asc' => $q->orderByRaw('COALESCE(discount_price, price) asc'),
            'price_desc' => $q->orderByRaw('COALESCE(discount_price, price) desc'),
            'cc_asc' => $q->orderBy('engine_cc'),
            'cc_desc' => $q->orderByDesc('engine_cc'),
            'popular' => $q->orderByDesc('views'),
            default => $q->latest(),
        };
        $q->orderByDesc('id');

        $bikes = $q->paginate(12)->withQueryString();
        $wished = $this->wishedIds('bike', $bikes->pluck('id')->all());
        $compareIds = $compare->ids();

        $data = [
            'bikes' => $bikes, 'wished' => $wished, 'compareIds' => $compareIds,
            'filters' => $v + ['sort' => $sort], 'sorts' => self::SORTS,
            'chips' => $this->chips($v, $request),
        ];

        if ($request->ajax() || $request->boolean('partial')) {
            return view('storefront.bikes._results', $data);
        }

        return view('storefront.bikes.index', $data + $this->filterOptions());
    }

    public function show(Request $request, Bike $bike, CompareService $compare)
    {
        abort_unless($bike->is_active, 404);

        $seen = (array) $request->session()->get('viewed_bikes', []);
        if (! in_array($bike->id, $seen, true)) {
            Bike::whereKey($bike->id)->increment('views');
            $request->session()->put('viewed_bikes', [...$seen, $bike->id]);
        }

        $bike->load(['brand', 'category', 'images', 'specifications']);
        $reviews = $bike->approvedReviews()->with('user:id,name')->latest()->paginate(6, ['*'], 'reviews')->withQueryString();
        $user = $request->user();
        $myReview = $user ? $bike->reviews()->where('user_id', $user->id)->first() : null;

        $related = Bike::active()->with('brand')->where('id', '!=', $bike->id)
            ->where(fn ($q) => $q->where('bike_category_id', $bike->bike_category_id)->orWhere('brand_id', $bike->brand_id))
            ->inRandomOrder()->limit(4)->get();

        $price = $bike->final_price;
        $emiDefaults = ['down' => (int) round($price * 0.2), 'rate' => (float) setting('emi_default_rate', 10), 'tenure' => 36];

        $msg = "Hi, I'm interested in the {$bike->full_name}. ".route('bikes.show', $bike);
        $wa = preg_replace('/\D+/', '', (string) setting('whatsapp_number', ''));

        return view('storefront.bikes.show', [
            'bike' => $bike, 'reviews' => $reviews, 'myReview' => $myReview, 'related' => $related,
            'specGroups' => $bike->specifications->groupBy(fn ($s) => $s->group ?: 'General'),
            'wishlisted' => $user ? $bike->wishlists()->where('user_id', $user->id)->exists() : false,
            'inCompare' => $compare->has($bike->id),
            'relatedWished' => $this->wishedIds('bike', $related->pluck('id')->all()),
            'emiDefaults' => $emiDefaults,
            'whatsappUrl' => $wa ? 'https://wa.me/'.$wa.'?text='.rawurlencode($msg) : null,
            'avgRating' => $bike->average_rating,
            'reviewCount' => $reviews->total(),
            'activeBooking' => $user ? $bike->bookings()->where('user_id', $user->id)->whereIn('status', ['pending', 'confirmed'])->first() : null,
        ]);
    }

    public function emi(EmiRequest $request, Bike $bike, EmiCalculator $emi): JsonResponse
    {
        $d = $request->validated();
        if ((float) $d['down_payment'] > $bike->final_price) {
            return response()->json(['message' => 'Down payment cannot exceed the bike price.', 'errors' => ['down_payment' => ['Down payment cannot exceed the bike price.']]], 422);
        }
        $r = $emi->calculate($bike->final_price, (float) $d['down_payment'], (float) $d['rate'], (int) $d['tenure']);

        return response()->json($r + [
            'emi_formatted' => money($r['emi']), 'financed_formatted' => money($r['financed']),
            'total_payable_formatted' => money($r['total_payable']), 'total_interest_formatted' => money($r['total_interest']),
        ]);
    }

    public function review(ReviewRequest $request, Bike $bike)
    {
        abort_unless($bike->is_active, 404);
        $user = $request->user();
        if ($user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            return back()->with('error', 'Please verify your email address before reviewing.');
        }
        if ($bike->reviews()->where('user_id', $user->id)->exists()) {
            return back()->with('error', 'You have already reviewed this bike.');
        }
        $auto = filter_var(setting('auto_approve_reviews', false), FILTER_VALIDATE_BOOL);
        Review::create($request->validated() + [
            'user_id' => $user->id, 'reviewable_type' => 'bike', 'reviewable_id' => $bike->id, 'is_approved' => $auto,
        ]);
        if (! $auto) {
            NotificationService::admins('reviews.manage', 'review', 'New review awaiting approval', "{$user->name} reviewed {$bike->name}.", url('/admin/reviews'));
        }

        return back()->with('success', $auto ? 'Thanks! Your review is live.' : 'Thanks! Your review will appear once approved.');
    }

    private function wishedIds(string $type, array $ids): array
    {
        if (! auth()->check() || ! $ids) {
            return [];
        }

        return Wishlist::where('user_id', auth()->id())->where('wishable_type', $type)->whereIn('wishable_id', $ids)->pluck('wishable_id')->all();
    }

    private function filterOptions(): array
    {
        return Cache::remember('bikes.filter_options', 300, function () {
            $base = Bike::active();
            $colors = (clone $base)->pluck('colors')->flatten()->filter()->unique()->sort()->values()->all();

            return [
                'brands' => Brand::where('is_active', true)->whereHas('bikes')->orderBy('name')->get(['id', 'name', 'slug']),
                'categories' => BikeCategory::where('is_active', true)->orderBy('sort')->orderBy('name')->get(['id', 'name', 'slug']),
                'transmissions' => (clone $base)->whereNotNull('transmission')->distinct()->orderBy('transmission')->pluck('transmission')->all(),
                'fuelTypes' => (clone $base)->whereNotNull('fuel_type')->distinct()->orderBy('fuel_type')->pluck('fuel_type')->all(),
                'colorOptions' => $colors,
                'years' => (clone $base)->whereNotNull('model_year')->distinct()->orderByDesc('model_year')->pluck('model_year')->all(),
                'conditions' => BikeCondition::options(),
            ];
        });
    }

    private function chips(array $v, Request $request): array
    {
        $labels = [
            'search' => 'Search', 'brand' => 'Brand', 'category' => 'Category', 'condition' => 'Condition', 'min_price' => 'Min price',
            'max_price' => 'Max price', 'min_cc' => 'Min cc', 'max_cc' => 'Max cc', 'transmission' => 'Transmission',
            'fuel_type' => 'Fuel', 'color' => 'Color', 'year' => 'Year', 'availability' => 'Availability',
        ];
        $chips = [];
        foreach ($labels as $k => $label) {
            if (isset($v[$k]) && $v[$k] !== '' && $v[$k] !== null) {
                $chips[] = ['label' => $label, 'value' => ucfirst(str_replace('_', ' ', (string) $v[$k])), 'url' => route('bikes.index', array_diff_key($request->query(), [$k => 1, 'page' => 1]))];
            }
        }

        return $chips;
    }
}
