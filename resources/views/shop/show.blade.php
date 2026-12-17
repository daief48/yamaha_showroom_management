@extends('layouts.app')
@section('title', $product->name)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 150))
@section('og_image', $product->thumbnail_url)
@section('og_type', 'product')
@php
    $gallery = $product->images->map(fn ($i) => asset_url($i->path, 'product'))->values();
    if ($gallery->isEmpty()) { $gallery = collect([$product->thumbnail_url]); }
    $stock = (int) $product->stock;
    $maxQty = max(1, min($stock, 99));
@endphp

@push('head')
@php
    $price = $product->has_discount ? $product->discount_price : $product->price;
    $productSchema = array_filter([
        '@type' => 'Product',
        'name' => $product->name,
        'description' => \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 300),
        'image' => $gallery->values()->all(),
        'sku' => $product->sku,
        'url' => url()->current(),
        'category' => $product->category?->name,
        'brand' => $product->brand?->name ? ['@type' => 'Brand', 'name' => $product->brand->name] : null,
        'offers' => [
            '@type' => 'Offer',
            'url' => url()->current(),
            'priceCurrency' => 'BDT',
            'price' => number_format((float) $price, 2, '.', ''),
            'availability' => $stock > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
        ],
        'aggregateRating' => ($reviewCount > 0 && $avgRating > 0) ? [
            '@type' => 'AggregateRating',
            'ratingValue' => (string) $avgRating,
            'reviewCount' => (string) $reviewCount,
        ] : null,
    ], fn ($v) => $v !== null && $v !== '' && $v !== []);
    $partJsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            $productSchema,
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => array_values(array_filter([
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Spare parts', 'item' => route('parts.index')],
                    $product->category ? ['@type' => 'ListItem', 'position' => 3, 'name' => $product->category->name, 'item' => route('parts.index', ['category' => $product->category->slug])] : null,
                    ['@type' => 'ListItem', 'position' => $product->category ? 4 : 3, 'name' => $product->name],
                ])),
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($partJsonLd, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<div class="container-x py-10">
    <x-breadcrumb :items="array_filter(['Spare parts' => route('parts.index'), ($product->category?->name) => $product->category ? route('parts.index', ['category' => $product->category->slug]) : null, $product->name => null], fn ($v, $k) => $k !== '', ARRAY_FILTER_USE_BOTH)" />

    <div class="mt-8 grid gap-10 lg:grid-cols-2">
        {{-- Gallery --}}
        <div data-swiper-wrap class="min-w-0">
            <div class="swiper overflow-hidden rounded-card border border-white/10 bg-ink-800" data-swiper='{"pagination":true,"navigation":true,"loop":false}'>
                <div class="swiper-wrapper">
                    @foreach ($gallery as $img)
                        <div class="swiper-slide"><img src="{{ $img }}" alt="{{ $product->name }} image {{ $loop->iteration }}" class="aspect-square w-full object-cover" @if(!$loop->first) loading="lazy" @endif></div>
                    @endforeach
                </div>
                @if ($gallery->count() > 1)
                    <div class="swiper-pagination"></div><div class="swiper-button-prev"></div><div class="swiper-button-next"></div>
                @endif
            </div>
        </div>

        {{-- Info --}}
        <div x-data="{ qty: 1, max: {{ $maxQty }} }">
            <p class="text-xs font-semibold uppercase tracking-[0.2em] text-muted">{{ $product->brand?->name ?? 'Genuine part' }}</p>
            <h1 class="mt-2 font-display text-3xl font-bold leading-tight sm:text-4xl">{{ $product->name }}</h1>
            <div class="mt-3 flex flex-wrap items-center gap-4 text-sm text-muted">
                <x-rating :value="$avgRating" :count="$reviewCount" size="md" />
                <span>SKU: <span class="font-mono text-fg">{{ $product->sku }}</span></span>
            </div>

            <div class="mt-6 flex items-end gap-3">
                <p class="font-display text-4xl font-bold">{{ money($product->final_price) }}</p>
                @if ($product->has_discount)
                    <p class="pb-1 text-lg text-muted line-through">{{ money($product->price) }}</p>
                    <x-badge color="solid">-{{ $product->discount_percent }}%</x-badge>
                @endif
            </div>

            <div class="mt-4">
                @if ($stock <= 0)
                    <x-badge color="gray">Out of stock</x-badge>
                @elseif ($product->is_low_stock)
                    <x-badge color="amber">Hurry — only {{ $stock }} left</x-badge>
                @else
                    <x-badge color="green">In stock</x-badge>
                @endif
            </div>

            @if ($product->description)<div class="prose-dark mt-6 text-sm leading-relaxed text-white/75">{!! nl2br(e($product->description)) !!}</div>@endif

            <div class="mt-8 flex flex-wrap items-center gap-4">
                @if ($stock > 0)
                    <div class="flex items-center rounded-full border border-white/15">
                        <button type="button" class="h-11 w-11 text-lg transition hover:text-brand-400" @click="qty = Math.max(1, qty - 1)" aria-label="Decrease quantity">−</button>
                        <input type="number" x-model.number="qty" min="1" max="{{ $maxQty }}" class="w-12 bg-transparent text-center text-sm font-semibold focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none" aria-label="Quantity" @change="qty = Math.min(max, Math.max(1, qty || 1))">
                        <button type="button" class="h-11 w-11 text-lg transition hover:text-brand-400" @click="qty = Math.min(max, qty + 1)" aria-label="Increase quantity">+</button>
                    </div>
                    <button type="button" data-add-to-cart data-type="product" data-id="{{ $product->id }}" :data-qty="qty" class="btn-primary btn-lg flex-1 sm:flex-none"><i data-lucide="shopping-bag" class="h-5 w-5"></i> Add to cart</button>
                @else
                    <button type="button" class="btn-ghost btn-lg" disabled>Currently unavailable</button>
                @endif
                <x-wishlist-button type="product" :id="$product->id" :active="in_array($product->id, $wishlisted)" class="!h-12 !w-12 border border-white/15" />
            </div>

            <dl class="mt-8 grid grid-cols-2 gap-4 rounded-card border border-white/10 bg-white/[0.03] p-5 text-sm">
                <div><dt class="text-muted">Category</dt><dd class="font-semibold">{{ $product->category?->name ?? '—' }}</dd></div>
                <div><dt class="text-muted">Brand</dt><dd class="font-semibold">{{ $product->brand?->name ?? '—' }}</dd></div>
                @if ($product->weight)<div><dt class="text-muted">Weight</dt><dd class="font-semibold">{{ $product->weight }}</dd></div>@endif
                <div><dt class="text-muted">Delivery</dt><dd class="font-semibold">Dhaka ৳{{ number_format((float) setting('delivery_charge_dhaka', 60)) }} · Outside ৳{{ number_format((float) setting('delivery_charge_outside', 120)) }}</dd></div>
            </dl>
        </div>
    </div>

    {{-- Compatibility --}}
    <section class="mt-16">
        <h2 class="font-display text-2xl font-bold uppercase">Compatible bikes</h2>
        @if ($product->compatibleBikes->isEmpty())
            <p class="mt-3 text-sm text-muted">This is a universal part / compatibility information is not listed.</p>
        @else
            <ul class="mt-4 flex flex-wrap gap-2">
                @foreach ($product->compatibleBikes as $bike)
                    <li><a href="{{ route('parts.index', ['bike' => $bike->slug]) }}" class="inline-flex items-center gap-2 rounded-full border border-white/12 bg-white/[0.04] px-4 py-2 text-sm transition hover:border-brand-500 hover:text-brand-400"><i data-lucide="bike" class="h-4 w-4"></i>{{ $bike->brand?->name }} {{ $bike->name }}</a></li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Reviews --}}
    <section class="mt-16" id="reviews">
        <h2 class="font-display text-2xl font-bold uppercase">Customer reviews</h2>
        <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_380px]">
            <div class="space-y-4">
                @forelse ($reviews as $review)
                    <article class="card p-5">
                        <div class="flex items-center justify-between gap-3"><x-rating :value="$review->rating" /><span class="text-xs text-muted">{{ $review->created_at->diffForHumans() }}</span></div>
                        @if ($review->title)<h3 class="mt-2 font-semibold">{{ $review->title }}</h3>@endif
                        <p class="mt-1 text-sm text-white/75">{{ $review->body }}</p>
                        <p class="mt-3 text-xs text-muted">— {{ $review->user?->name ?? 'Customer' }}</p>
                    </article>
                @empty
                    <x-empty-state icon="message-square" title="No reviews yet" text="Be the first to share your experience with this part." />
                @endforelse
                {{ $reviews->fragment('reviews')->links() }}
            </div>
            <div class="card h-fit p-6">
                <h3 class="font-display text-lg font-bold">Write a review</h3>
                @auth
                    @if ($myReview)
                        <p class="mt-3 text-sm text-muted">You reviewed this product{{ $myReview->is_approved ? '.' : ' — it is awaiting approval.' }}</p>
                    @else
                        <form method="POST" action="{{ route('parts.reviews.store', $product) }}" class="mt-4 space-y-4" x-data="{ r: {{ (int) old('rating', 5) }} }">
                            @csrf
                            <div>
                                <span class="label">Rating</span>
                                <div class="flex gap-1" role="radiogroup" aria-label="Rating">
                                    @for ($i = 1; $i <= 5; $i++)
                                        <button type="button" @click="r={{ $i }}" class="text-2xl transition" :class="r >= {{ $i }} ? 'text-amber-400' : 'text-white/20'" aria-label="{{ $i }} stars">★</button>
                                    @endfor
                                </div>
                                <input type="hidden" name="rating" :value="r">
                                <x-error name="rating" />
                            </div>
                            <x-input name="title" label="Title" :value="old('title')" maxlength="120" />
                            <x-textarea name="body" label="Your review" rows="4" required />
                            <button class="btn-primary btn-block">Submit review</button>
                            <p class="text-xs text-muted">Reviews are published after moderation.</p>
                        </form>
                    @endif
                @else
                    <p class="mt-3 text-sm text-muted">Please sign in to review this product.</p>
                    <a href="{{ route('login') }}" class="btn-primary mt-4">Sign in</a>
                @endauth
            </div>
        </div>
    </section>

    @if ($related->isNotEmpty())
        <section class="mt-16">
            <h2 class="font-display text-2xl font-bold uppercase">You may also like</h2>
            <div class="mt-6 grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">
                @foreach ($related as $p)<x-product-card :product="$p" :wishlisted="in_array($p->id, $wishlisted)" />@endforeach
            </div>
        </section>
    @endif
</div>
@endsection
