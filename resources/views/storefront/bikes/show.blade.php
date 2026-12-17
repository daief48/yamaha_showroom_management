@extends('layouts.app')
@section('title', $bike->full_name)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $bike->description), 155))
@section('og_image', $bike->thumbnail_url)
@section('og_type', 'product')
@php
    $gallery = $bike->images->map(fn ($i) => ['src' => asset_url($i->path, 'bike'), 'alt' => $i->alt ?: $bike->name])->values();
    if ($gallery->isEmpty()) { $gallery = collect([['src' => $bike->thumbnail_url, 'alt' => $bike->name]]); }
    elseif ($bike->thumbnail) { $gallery->prepend(['src' => $bike->thumbnail_url, 'alt' => $bike->name]); }
    $inStock = $bike->stock > 0;
    $quick = array_filter([
        'Engine' => $bike->engine_cc ? $bike->engine_cc.' cc' : null, 'Power' => $bike->power, 'Torque' => $bike->torque,
        'Top speed' => $bike->top_speed, 'Mileage' => $bike->mileage, 'Weight' => $bike->weight, 'Transmission' => $bike->transmission, 'Fuel' => $bike->fuel_type,
    ]);
@endphp

@push('head')
@php
    $price = $bike->has_discount ? $bike->discount_price : $bike->price;
    $productSchema = array_filter([
        '@type' => 'Product',
        'name' => $bike->full_name,
        'description' => \Illuminate\Support\Str::limit(strip_tags((string) $bike->description), 300),
        'image' => $gallery->pluck('src')->values()->all(),
        'sku' => $bike->sku,
        'url' => url()->current(),
        'category' => $bike->category?->name,
        'brand' => $bike->brand?->name ? ['@type' => 'Brand', 'name' => $bike->brand->name] : null,
        'offers' => [
            '@type' => 'Offer',
            'url' => url()->current(),
            'priceCurrency' => 'BDT',
            'price' => number_format((float) $price, 2, '.', ''),
            'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => $bike->is_used ? 'https://schema.org/UsedCondition' : 'https://schema.org/NewCondition',
        ],
        'aggregateRating' => ($reviewCount > 0 && $avgRating > 0) ? [
            '@type' => 'AggregateRating',
            'ratingValue' => (string) $avgRating,
            'reviewCount' => (string) $reviewCount,
        ] : null,
    ], fn ($v) => $v !== null && $v !== '' && $v !== []);
    $bikeJsonLd = [
        '@context' => 'https://schema.org',
        '@graph' => [
            $productSchema,
            [
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'Bikes', 'item' => route('bikes.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $bike->name],
                ],
            ],
        ],
    ];
@endphp
<script type="application/ld+json">{!! json_encode($bikeJsonLd, JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
<section class="pb-10 pt-28">
    <div class="container-x">
        <x-breadcrumb :items="['Bikes' => route('bikes.index'), $bike->name => null]" class="mb-8" />

        <div class="grid gap-10 lg:grid-cols-[1.15fr_1fr]">
            {{-- Gallery --}}
            <div x-data="{ i: 0, box: false, imgs: @js($gallery), next() { this.i = (this.i + 1) % this.imgs.length }, prev() { this.i = (this.i - 1 + this.imgs.length) % this.imgs.length } }" @keydown.window.arrow-right="box && next()" @keydown.window.arrow-left="box && prev()" @keydown.escape.window="box=false">
                <div class="group relative aspect-[4/3] overflow-hidden rounded-card border border-white/10 bg-ink-800">
                    <template x-for="(im, n) in imgs" :key="n">
                        <img x-show="i === n" x-transition.opacity.duration.400ms :src="im.src" :alt="im.alt" class="absolute inset-0 h-full w-full cursor-zoom-in object-cover" @click="box=true">
                    </template>
                    <div class="absolute left-4 top-4 flex gap-2">
                        @if ($bike->has_discount)<x-badge color="solid">-{{ $bike->discount_percent }}%</x-badge>@endif
                        @if ($bike->is_used)<x-badge color="white">Pre-owned</x-badge>@endif
                    </div>
                    <template x-if="imgs.length > 1">
                        <div>
                            <button type="button" @click="prev()" class="absolute left-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-ink-950/60 backdrop-blur transition hover:bg-brand-500" aria-label="Previous image"><i data-lucide="chevron-left" class="h-5 w-5"></i></button>
                            <button type="button" @click="next()" class="absolute right-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-ink-950/60 backdrop-blur transition hover:bg-brand-500" aria-label="Next image"><i data-lucide="chevron-right" class="h-5 w-5"></i></button>
                        </div>
                    </template>
                    <button type="button" @click="box=true" class="absolute bottom-3 right-3 flex h-10 w-10 items-center justify-center rounded-full bg-ink-950/60 backdrop-blur" aria-label="Open fullscreen"><i data-lucide="maximize-2" class="h-4 w-4"></i></button>
                </div>
                <div class="mt-4 flex gap-3 overflow-x-auto pb-1" x-show="imgs.length > 1">
                    <template x-for="(im, n) in imgs" :key="'t'+n">
                        <button type="button" @click="i = n" class="h-16 w-24 shrink-0 overflow-hidden rounded-xl border-2 transition" :class="i === n ? 'border-brand-500' : 'border-transparent opacity-60 hover:opacity-100'" :aria-label="'Image ' + (n+1)"><img :src="im.src" :alt="im.alt" class="h-full w-full object-cover"></button>
                    </template>
                </div>
                <div x-cloak x-show="box" x-transition.opacity class="fixed inset-0 z-[100] flex items-center justify-center bg-black/95 p-4" @click.self="box=false" role="dialog" aria-modal="true">
                    <img :src="imgs[i].src" :alt="imgs[i].alt" class="max-h-[88vh] max-w-full rounded-xl object-contain">
                    <button type="button" @click="box=false" class="absolute right-5 top-5 flex h-11 w-11 items-center justify-center rounded-full bg-white/10" aria-label="Close"><i data-lucide="x" class="h-5 w-5"></i></button>
                    <template x-if="imgs.length > 1"><div>
                        <button type="button" @click="prev()" class="absolute left-5 top-1/2 flex h-12 w-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10" aria-label="Previous"><i data-lucide="chevron-left" class="h-6 w-6"></i></button>
                        <button type="button" @click="next()" class="absolute right-5 top-1/2 flex h-12 w-12 -translate-y-1/2 items-center justify-center rounded-full bg-white/10" aria-label="Next"><i data-lucide="chevron-right" class="h-6 w-6"></i></button>
                    </div></template>
                </div>
            </div>

            {{-- Summary --}}
            <div>
                <p class="eyebrow">{{ $bike->brand?->name }}@if($bike->category) · {{ $bike->category->name }}@endif @if($bike->model_year) · {{ $bike->model_year }}@endif</p>
                <h1 class="mt-3 font-display text-4xl font-bold leading-tight sm:text-5xl">{{ $bike->name }}</h1>
                <div class="mt-4 flex flex-wrap items-center gap-4">
                    <x-rating :value="$avgRating" :count="$reviewCount" size="md" />
                    @if ($inStock)<x-badge color="green">{{ $bike->stock <= 3 ? 'Only '.$bike->stock.' left' : 'In stock' }}</x-badge>@else<x-badge color="gray">Sold out</x-badge>@endif
                    <span class="text-xs text-muted">{{ number_format($bike->views) }} views</span>
                </div>

                <div class="mt-6 flex items-end gap-4">
                    <p class="font-display text-4xl font-bold">{{ money($bike->final_price) }}</p>
                    @if ($bike->has_discount)<p class="pb-1 text-lg text-muted line-through">{{ money($bike->price) }}</p><span class="pb-1 text-sm font-semibold text-emerald-400">Save {{ money($bike->savings) }}</span>@endif
                </div>

                @if ($bike->is_used)
                    <ul class="mt-4 flex flex-wrap gap-2 text-xs text-white/70">
                        @if ($bike->used_km)<li class="rounded-full border border-white/10 px-3 py-1">{{ number_format($bike->used_km) }} km driven</li>@endif
                        @if ($bike->owner_count)<li class="rounded-full border border-white/10 px-3 py-1">{{ $bike->owner_count }} {{ \Illuminate\Support\Str::plural('owner', $bike->owner_count) }}</li>@endif
                        @if ($bike->reg_year)<li class="rounded-full border border-white/10 px-3 py-1">Registered {{ $bike->reg_year }}</li>@endif
                    </ul>
                @endif

                @if ($bike->colors)
                    <div class="mt-6"><p class="label">Available colors</p>
                        <div class="flex flex-wrap gap-2">@foreach ($bike->colors as $c)<span class="rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-xs">{{ $c }}</span>@endforeach</div></div>
                @endif

                @if ($quick)
                    <dl class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach (array_slice($quick, 0, 8, true) as $k => $v)
                            <div class="rounded-xl border border-white/10 bg-white/[0.03] p-3"><dt class="text-[10px] uppercase tracking-wider text-muted">{{ $k }}</dt><dd class="mt-1 text-sm font-semibold">{{ $v }}</dd></div>
                        @endforeach
                    </dl>
                @endif

                <div class="mt-8 grid gap-3 sm:grid-cols-2">
                    @auth
                        @if ($activeBooking)
                            <div class="btn-ghost justify-center sm:col-span-2 !cursor-default">Booking {{ $activeBooking->booking_no }} · {{ $activeBooking->status->label() }}</div>
                        @elseif ($inStock)
                            <button type="button" class="btn-primary btn-lg" @click="$dispatch('open-modal','book-bike')"><i data-lucide="calendar-check" class="h-5 w-5"></i> Book this bike</button>
                        @else
                            <button type="button" class="btn-primary btn-lg opacity-50" disabled>Sold out</button>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn-primary btn-lg"><i data-lucide="calendar-check" class="h-5 w-5"></i> Log in to book</a>
                    @endauth
                    <a href="{{ route('test-ride.index', ['bike' => $bike->slug]) }}" class="btn-ghost btn-lg"><i data-lucide="key-round" class="h-5 w-5"></i> Book a test ride</a>
                    @if ($whatsappUrl)<a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="btn-ghost btn-lg"><i data-lucide="message-circle" class="h-5 w-5"></i> WhatsApp inquiry</a>@endif
                    <button type="button" data-compare data-slug="{{ $bike->slug }}" data-id="{{ $bike->id }}" data-name="{{ $bike->name }}" data-image="{{ $bike->thumbnail_url }}"
                        class="btn-ghost btn-lg [&.is-active]:border-brand-500 [&.is-active]:bg-brand-500/15"><i data-lucide="git-compare" class="h-5 w-5"></i> <span data-compare-label>{{ $inCompare ? 'Added' : 'Compare' }}</span></button>
                    <div class="flex items-center gap-3 text-sm text-muted sm:col-span-2">
                        <x-wishlist-button type="bike" :id="$bike->id" :active="$wishlisted" class="!bg-white/5" /> <span>Save to wishlist</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Description + specs + EMI --}}
<section class="py-10">
    <div class="container-x grid gap-10 lg:grid-cols-[1.15fr_1fr]">
        <div class="space-y-10">
            @if ($bike->description)
                <div><h2 class="font-display text-2xl font-bold">Overview</h2><div class="prose-dark mt-4">{!! nl2br(e($bike->description)) !!}</div></div>
            @endif
            @if ($specGroups->count())
                <div x-data="{ open: '{{ $specGroups->keys()->first() }}' }">
                    <h2 class="font-display text-2xl font-bold">Specifications</h2>
                    <div class="mt-4 divide-y divide-white/10 overflow-hidden rounded-card border border-white/10 bg-ink-900">
                        @foreach ($specGroups as $group => $specs)
                            <div>
                                <button type="button" class="flex w-full items-center justify-between px-5 py-4 text-left font-display font-semibold hover:text-brand-400" @click="open = open === @js($group) ? '' : @js($group)" :aria-expanded="open === @js($group)">
                                    {{ $group }}<i data-lucide="chevron-down" class="h-4 w-4 transition" :class="open === @js($group) && 'rotate-180'"></i></button>
                                <dl x-cloak x-show="open === @js($group)" x-collapse class="divide-y divide-white/5 px-5 pb-3">
                                    @foreach ($specs as $s)<div class="flex justify-between gap-6 py-2.5 text-sm"><dt class="text-muted">{{ $s->key }}</dt><dd class="text-right font-medium">{{ $s->value }}</dd></div>@endforeach
                                </dl>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        {{-- EMI --}}
        <aside>
            <div class="card sticky top-28 p-6" x-data="emi({{ (float) $bike->final_price }}, {{ $emiDefaults['down'] }}, {{ $emiDefaults['rate'] }}, {{ $emiDefaults['tenure'] }})">
                <h2 class="font-display text-xl font-bold"><i data-lucide="calculator" class="mr-2 inline h-5 w-5 text-brand-500"></i>EMI calculator</h2>
                <div class="mt-5 space-y-5">
                    <div><div class="flex justify-between text-sm"><label for="emi-down" class="text-muted">Down payment</label><span class="font-semibold" x-text="fmt(down)"></span></div>
                        <input id="emi-down" type="range" min="0" :max="price" step="1000" x-model.number="down" class="w-full accent-brand-500"></div>
                    <div><div class="flex justify-between text-sm"><label for="emi-rate" class="text-muted">Interest rate (% p.a.)</label><span class="font-semibold" x-text="rate + '%'"></span></div>
                        <input id="emi-rate" type="range" min="0" max="{{ \App\Services\EmiCalculator::MAX_RATE }}" step="0.25" x-model.number="rate" class="w-full accent-brand-500"></div>
                    <div><div class="flex justify-between text-sm"><label for="emi-ten" class="text-muted">Tenure</label><span class="font-semibold" x-text="tenure + ' months'"></span></div>
                        <input id="emi-ten" type="range" min="{{ \App\Services\EmiCalculator::MIN_TENURE }}" max="{{ \App\Services\EmiCalculator::MAX_TENURE }}" step="1" x-model.number="tenure" class="w-full accent-brand-500"></div>
                </div>
                <div class="mt-6 rounded-xl bg-brand-500/10 p-5 text-center ring-1 ring-brand-500/30">
                    <p class="text-xs uppercase tracking-widest text-muted">Monthly EMI</p>
                    <p class="font-display text-4xl font-bold" x-text="fmt(emi)"></p>
                </div>
                <dl class="mt-5 space-y-2 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Loan amount</dt><dd class="font-medium" x-text="fmt(financed)"></dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Total interest</dt><dd class="font-medium" x-text="fmt(interest)"></dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Total payable</dt><dd class="font-medium" x-text="fmt(total)"></dd></div>
                </dl>
                <p class="mt-4 text-xs text-muted">Indicative figures on a reducing-balance basis. Final terms depend on the financing partner.</p>
            </div>
        </aside>
    </div>
</section>

{{-- Reviews --}}
<section class="py-10" id="reviews">
    <div class="container-x grid gap-10 lg:grid-cols-[1.15fr_1fr]">
        <div>
            <h2 class="font-display text-2xl font-bold">Rider reviews</h2>
            @forelse ($reviews as $r)
                <article class="mt-4 rounded-card border border-white/10 bg-ink-900 p-5">
                    <div class="flex items-center justify-between"><p class="font-semibold">{{ $r->user?->name ?? 'Rider' }}</p><x-rating :value="$r->rating" /></div>
                    @if ($r->title)<p class="mt-2 font-display font-semibold">{{ $r->title }}</p>@endif
                    <p class="mt-1 text-sm text-white/70">{{ $r->body }}</p>
                    <p class="mt-3 text-xs text-muted">{{ $r->created_at->diffForHumans() }}</p>
                </article>
            @empty
                <x-empty-state class="mt-4" icon="message-square" title="No reviews yet" text="Be the first to share your experience with this bike." />
            @endforelse
            <x-pagination :paginator="$reviews" />
        </div>
        <div>
            <div class="card p-6">
                <h3 class="font-display text-lg font-bold">Write a review</h3>
                @guest
                    <p class="mt-3 text-sm text-muted">Please <a href="{{ route('login') }}" class="text-brand-400 underline">log in</a> to review this bike.</p>
                @else
                    @if ($myReview)
                        <p class="mt-3 text-sm text-muted">You reviewed this bike{{ $myReview->is_approved ? '.' : ' — it is awaiting approval.' }}</p>
                    @else
                        <form method="POST" action="{{ route('bikes.reviews.store', $bike) }}" class="mt-4 space-y-4" x-data="{ r: {{ (int) old('rating', 0) }} }">
                            @csrf
                            <div><span class="label">Rating</span>
                                <div class="flex gap-1">@for ($s = 1; $s <= 5; $s++)<button type="button" @click="r = {{ $s }}" class="text-2xl transition" :class="r >= {{ $s }} ? 'text-amber-400' : 'text-white/20'" aria-label="{{ $s }} stars">★</button>@endfor</div>
                                <input type="hidden" name="rating" :value="r"><x-error name="rating" /></div>
                            <x-input name="title" label="Title" />
                            <x-textarea name="body" label="Your review" rows="4" required />
                            <button class="btn-primary" type="submit">Submit review</button>
                        </form>
                    @endif
                @endguest
            </div>
        </div>
    </div>
</section>

@if ($related->count())
<section class="py-14">
    <div class="container-x">
        <x-section-heading eyebrow="You may also like" title="Related <span class='text-gradient'>bikes</span>" />
        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4" data-reveal-group>
            @foreach ($related as $rb)<x-bike-card :bike="$rb" :wishlisted="in_array($rb->id, $relatedWished)" />@endforeach
        </div>
    </div>
</section>
@endif

@auth
<x-modal name="book-bike" title="Book {{ $bike->name }}" max="max-w-md">
    <form method="POST" action="{{ route('bikes.book', $bike) }}" class="space-y-4">
        @csrf
        @if ($bike->colors)
            <div><label class="label" for="bk-color">Colour</label>
                <select id="bk-color" name="color" class="field" required>@foreach ($bike->colors as $c)<option value="{{ $c }}" @selected(old('color') === $c)>{{ $c }}</option>@endforeach</select><x-error name="color" /></div>
        @endif
        <x-textarea name="notes" label="Notes (optional)" rows="3" />
        <p class="text-xs text-muted">No payment is taken now. Our sales team will confirm availability and contact you.</p>
        <button class="btn-primary btn-block" type="submit">Confirm booking</button>
    </form>
</x-modal>
@endauth

@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('emi', (price, down, rate, tenure) => ({
        price, down, rate, tenure,
        get financed() { return Math.max(0, this.price - this.down); },
        get emi() {
            const n = Math.max(1, this.tenure), r = this.rate / 1200, p = this.financed;
            if (!p) return 0;
            if (!r) return p / n;
            const f = Math.pow(1 + r, n); return p * r * f / (f - 1);
        },
        get total() { return this.emi * this.tenure; },
        get interest() { return Math.max(0, this.total - this.financed); },
        fmt(v) { return '৳' + Math.round(v).toLocaleString('en-US'); },
    }));
});
</script>
@endpush
