@extends('layouts.app')
@section('title', 'Premium Superbikes, Spare Parts & Service')
@section('main_class', '')

@section('content')
@php
    $heroBanner = $banners->first();
    $heroImg = $heroBanner ? $heroBanner->image_url : asset('images/hero/hero-sunset-ride.jpg');
    $brandNames = $brands->pluck('name')->all() ?: ['Yamaha', 'Kawasaki', 'Ducati', 'KTM', 'Honda', 'Suzuki', 'Harley-Davidson', 'Royal Enfield', 'BMW', 'Triumph'];
    $catFallback = [
        ['name' => 'Sport & Superbikes', 'slug' => 'sport', 'image' => 'images/bikes/ducati-supersport-red.jpg', 'desc' => 'Track-bred performance for the street.'],
        ['name' => 'Cruisers', 'slug' => 'cruiser', 'image' => 'images/bikes/cruiser-blackout.jpg', 'desc' => 'Low, loud and effortlessly cool.'],
        ['name' => 'Naked & Street', 'slug' => 'naked', 'image' => 'images/bikes/kawasaki-ninja-green.jpg', 'desc' => 'Raw torque, upright attitude.'],
        ['name' => 'Classic & Retro', 'slug' => 'classic', 'image' => 'images/bikes/classic-retro-black.jpg', 'desc' => 'Timeless lines, modern reliability.'],
    ];
    $cats = $categories->isNotEmpty()
        ? $categories->values()->map(fn ($c, $i) => ['name' => $c->name, 'slug' => $c->slug, 'image' => $c->image ?: $catFallback[$i % 4]['image'], 'desc' => $c->description ?: ($c->bikes_count.' models'), 'count' => $c->bikes_count])
        : collect($catFallback);
    $why = [
        ['shield-check', 'Authorized & genuine', 'Every bike and part is sourced directly from manufacturers with full warranty.'],
        ['wrench', 'Race-grade workshop', 'Factory-trained mechanics, OEM tooling and transparent service packages.'],
        ['badge-percent', 'Easy EMI financing', 'Flexible instalments with partner banks and a quick approval process.'],
        ['truck', 'Delivered nationwide', 'Insured doorstep delivery for parts, and PDI-checked bike handover.'],
    ];
@endphp

{{-- ============ HERO ============ --}}
<section class="relative isolate flex min-h-[100svh] items-end overflow-hidden noise" data-hero>
    <img data-hero-bg data-parallax="0.12" src="{{ $heroImg }}" alt="" fetchpriority="high" class="absolute inset-0 -z-20 h-[115%] w-full object-cover object-[65%_50%]">
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink-950 via-ink-950/55 to-ink-950/25"></div>
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-ink-950/90 via-ink-950/40 to-transparent"></div>
    <div class="absolute inset-0 -z-10 bg-grid opacity-30 [mask-image:linear-gradient(to_bottom,black,transparent_70%)]"></div>
    <div class="pointer-events-none absolute -left-40 top-1/4 -z-10 h-[420px] w-[420px] animate-float rounded-full bg-brand-500/25 blur-[140px]"></div>
    <div class="pointer-events-none absolute -right-20 bottom-10 -z-10 h-72 w-72 animate-float rounded-full bg-brand-600/20 blur-[120px] [animation-delay:-3s]"></div>
    <div class="pointer-events-none absolute right-[8%] top-[22%] -z-10 hidden h-px w-64 bg-gradient-to-r from-transparent via-brand-500 to-transparent lg:block" data-parallax="-0.3"></div>
    <div class="pointer-events-none absolute right-[14%] top-[30%] -z-10 hidden h-px w-40 bg-gradient-to-r from-transparent via-white/60 to-transparent lg:block" data-parallax="-0.5"></div>

    <div class="container-x pb-28 pt-40 sm:pb-32">
        <p class="eyebrow mb-8" data-hero-fade>{{ $heroBanner?->subtitle ?: 'Dhaka\'s premium superbike showroom' }}</p>
        <h1 class="display-xl max-w-5xl">
            @if ($heroBanner && $heroBanner->title)
                <span class="split-line"><span>{{ $heroBanner->title }}</span></span>
            @else
                <span class="split-line"><span>Ride</span></span>
                <span class="split-line"><span class="text-outline">Beyond</span></span>
                <span class="split-line"><span>Limits<span class="text-brand-500">.</span></span></span>
            @endif
        </h1>
        <p class="mt-8 max-w-xl text-base leading-relaxed text-white/70 sm:text-lg" data-hero-fade>Hand-picked superbikes, genuine spare parts and a race-grade service center — everything a rider needs, under one roof.</p>
        <div class="mt-10 flex flex-wrap items-center gap-4" data-hero-fade>
            <a href="{{ $heroBanner?->cta_url ?: url('/bikes') }}" class="btn-primary btn-lg" data-magnetic>{{ $heroBanner?->cta_text ?: 'Explore Bikes' }} <i data-lucide="arrow-right" class="h-5 w-5"></i></a>
            <a href="{{ url('/service/book') }}" class="btn-ghost btn-lg" data-magnetic>Book a Service</a>
        </div>
    </div>

    <div class="absolute bottom-8 right-6 hidden items-center gap-4 sm:flex lg:right-12" data-hero-fade>
        <span class="text-[10px] font-semibold uppercase tracking-[0.35em] text-white/60 [writing-mode:vertical-rl]">Scroll</span>
        <span class="relative block h-14 w-6 rounded-full border border-white/30"><span class="absolute left-1/2 top-2 h-2 w-1 -translate-x-1/2 animate-scroll-dot rounded-full bg-brand-500"></span></span>
    </div>
</section>

{{-- ============ BRAND MARQUEE ============ --}}
<section class="overflow-hidden border-y border-white/8 bg-ink-900/60 py-7" aria-label="Brands">
    <div class="flex w-max animate-marquee gap-16 whitespace-nowrap hover:[animation-play-state:paused]">
        @foreach ([1, 2] as $loop2)
            <div class="flex shrink-0 items-center gap-16" @if($loop2 === 2) aria-hidden="true" @endif>
                @foreach ($brandNames as $bn)
                    <a href="{{ url('/bikes?brand='.\Illuminate\Support\Str::slug($bn)) }}" tabindex="{{ $loop2 === 2 ? -1 : 0 }}" class="flex items-center gap-16 font-display text-3xl font-bold uppercase tracking-widest text-white/25 transition hover:text-white">{{ $bn }}<span class="h-1.5 w-1.5 rounded-full bg-brand-500"></span></a>
                @endforeach
            </div>
        @endforeach
    </div>
</section>

{{-- ============ PROMO BANNERS (only when configured) ============ --}}
@if ($banners->count() > 1)
<section class="container-x pt-20">
    <div class="relative" data-swiper-wrap>
        <div class="swiper overflow-hidden rounded-card" data-swiper='{"slidesPerView":1,"loop":true,"autoplay":true,"pagination":true}'>
            <div class="swiper-wrapper">
                @foreach ($banners->skip(1) as $b)
                    <a href="{{ $b->cta_url ?: url('/bikes') }}" class="swiper-slide relative block aspect-[21/9] min-h-[220px] overflow-hidden">
                        <img src="{{ $b->image_url }}" alt="{{ $b->title }}" class="absolute inset-0 h-full w-full object-cover" loading="lazy">
                        <div class="absolute inset-0 bg-gradient-to-r from-ink-950/90 to-transparent"></div>
                        <div class="relative flex h-full max-w-xl flex-col justify-center p-8 sm:p-14"><h3 class="display-lg !text-3xl sm:!text-5xl">{{ $b->title }}</h3><p class="mt-3 text-sm text-white/70">{{ $b->subtitle }}</p></div>
                    </a>
                @endforeach
            </div>
        </div>
        <div class="swiper-pagination !bottom-4"></div>
    </div>
</section>
@endif

{{-- ============ FEATURED BIKES ============ --}}
<section class="relative overflow-x-clip py-28">
    <div class="container-x">
        <x-section-heading eyebrow="Showroom floor" title="Featured <span class='text-outline'>machines</span>" text="Our current favourites — every bike is inspected, PDI-checked and ready to ride." :link="url('/bikes')" link-label="All bikes" />
    </div>
    @if ($featuredBikes->isNotEmpty())
        <div class="container-x relative" data-swiper-wrap>
            <div class="swiper !overflow-visible sm:!overflow-hidden" data-swiper='{"slidesPerView":1.15,"spaceBetween":18,"navigation":true,"breakpoints":{"640":{"slidesPerView":2.1,"spaceBetween":22},"1024":{"slidesPerView":3,"spaceBetween":26},"1280":{"slidesPerView":3.4,"spaceBetween":28}}}'>
                <div class="swiper-wrapper pb-2">
                    @foreach ($featuredBikes as $bike)
                        <div class="swiper-slide !h-auto"><x-bike-card :bike="$bike" /></div>
                    @endforeach
                </div>
            </div>
            <div class="mt-8 flex justify-end gap-3">
                <button class="swiper-button-prev !static !m-0 flex !h-12 !w-12 items-center justify-center rounded-full border border-white/15 !text-white after:!text-sm hover:border-brand-500 hover:bg-brand-500" aria-label="Previous"></button>
                <button class="swiper-button-next !static !m-0 flex !h-12 !w-12 items-center justify-center rounded-full border border-white/15 !text-white after:!text-sm hover:border-brand-500 hover:bg-brand-500" aria-label="Next"></button>
            </div>
        </div>
    @else
        <div class="container-x"><x-empty-state icon="bike" title="New arrivals landing soon" text="Our showroom lineup is being refreshed. Visit us or check back shortly." action-label="Visit the showroom" :action-url="url('/contact')" /></div>
    @endif
</section>

{{-- ============ CATEGORIES (asymmetric bento) ============ --}}
<section class="relative py-12 pb-28">
    <div class="container-x">
        <x-section-heading eyebrow="Find your ride" title="Choose your <span class='text-outline'>style</span>" />
        <div class="grid auto-rows-[260px] gap-4 md:grid-cols-6 md:auto-rows-[300px]" data-reveal-group data-stagger="0.12">
            @foreach ($cats->take(4) as $i => $c)
                @php $span = match($i) { 0 => 'md:col-span-4 md:row-span-1', 1 => 'md:col-span-2', 2 => 'md:col-span-2', default => 'md:col-span-4' }; @endphp
                <a href="{{ url('/bikes?category='.$c['slug']) }}" class="group relative isolate overflow-hidden rounded-card {{ $span }}">
                    <img src="{{ asset_url($c['image'], 'bike') }}" alt="" loading="lazy" class="absolute inset-0 -z-10 h-full w-full object-cover transition duration-[1200ms] ease-out group-hover:scale-110">
                    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink-950 via-ink-950/30 to-transparent transition group-hover:from-brand-900/80"></div>
                    <div class="flex h-full flex-col justify-end p-7">
                        <span class="mb-2 text-[11px] font-semibold uppercase tracking-[0.3em] text-brand-400">{{ isset($c['count']) ? $c['count'].' models' : 'Collection' }}</span>
                        <h3 class="font-display text-3xl font-bold uppercase leading-none tracking-tight sm:text-4xl">{{ $c['name'] }}</h3>
                        <p class="mt-2 max-w-xs text-sm text-white/60">{{ $c['desc'] }}</p>
                        <span class="absolute right-6 top-6 flex h-11 w-11 items-center justify-center rounded-full border border-white/25 bg-ink-950/30 backdrop-blur transition group-hover:rotate-45 group-hover:border-brand-500 group-hover:bg-brand-500"><i data-lucide="arrow-up-right" class="h-5 w-5"></i></span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ============ STATS ============ --}}
<section class="relative isolate overflow-hidden py-28 noise">
    <img src="{{ asset('images/hero/hero-night-naked.jpg') }}" alt="" loading="lazy" data-parallax="0.15" class="absolute inset-0 -z-20 h-[125%] w-full object-cover">
    <div class="absolute inset-0 -z-10 bg-ink-950/85"></div>
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand-900/40 via-transparent to-transparent"></div>
    <div class="container-x grid grid-cols-2 gap-x-6 gap-y-14 lg:grid-cols-4">
        <x-stat-counter :value="$stats['bikes_sold']" suffix="+" label="Bikes sold" />
        <x-stat-counter :value="$stats['riders']" suffix="+" label="Happy riders" />
        <x-stat-counter :value="$stats['service_jobs']" suffix="+" label="Service jobs done" />
        <x-stat-counter :value="$stats['years']" suffix="" label="Years of passion" />
    </div>
</section>

{{-- ============ SPARE PARTS ============ --}}
@if ($featuredParts->isNotEmpty())
<section class="py-28">
    <div class="container-x">
        <x-section-heading eyebrow="Genuine parts" title="Upgrade &amp; <span class='text-outline'>maintain</span>" text="OEM-grade spares, tyres, helmets and performance accessories — shipped across Bangladesh." :link="url('/parts')" link-label="Shop all parts" />
        <div class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4" data-reveal-group>
            @foreach ($featuredParts as $p)<x-product-card :product="$p" />@endforeach
        </div>
    </div>
</section>
@endif

{{-- ============ SERVICE ============ --}}
<section class="relative py-28">
    <div class="container-x grid items-center gap-14 lg:grid-cols-2 lg:gap-20">
        <div class="reveal-img relative aspect-[4/5] overflow-hidden rounded-card">
            <img src="{{ asset('images/services/workshop-mechanic.jpg') }}" alt="Mechanic tuning a motorcycle in our workshop" loading="lazy" class="h-full w-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-ink-950/70 to-transparent"></div>
            <div class="glass absolute bottom-6 left-6 right-6 rounded-2xl p-5"><p class="text-xs uppercase tracking-[0.25em] text-brand-400">Certified workshop</p><p class="mt-1 font-display text-lg font-semibold">Track-day tune-ups to full overhauls</p></div>
        </div>
        <div>
            <p class="eyebrow mb-5 reveal">Service center</p>
            <h2 class="display-lg" data-split>Care that keeps you <span class="text-outline">fast</span></h2>
            <p class="reveal mt-6 max-w-lg text-muted">Pick a transparent package, choose a slot, and track progress live from your dashboard. No surprises, only genuine parts.</p>
            <div class="mt-10 space-y-3" data-reveal-group>
                @forelse ($packages as $pkg)
                    <a href="{{ url('/service/packages') }}" class="group flex items-center justify-between gap-4 rounded-2xl border border-white/10 bg-white/[0.03] p-5 transition hover:border-brand-500/60 hover:bg-white/[0.06]">
                        <div class="min-w-0"><h3 class="font-display text-lg font-semibold">{{ $pkg->name }}</h3><p class="mt-1 line-clamp-1 text-sm text-muted">{{ is_array($pkg->includes) && $pkg->includes ? implode(' · ', array_slice($pkg->includes, 0, 3)) : \Illuminate\Support\Str::limit(strip_tags((string) $pkg->description), 70) }}</p></div>
                        <div class="shrink-0 text-right"><p class="text-[10px] uppercase tracking-widest text-muted">From</p><p class="font-display text-xl font-bold">{{ money($pkg->base_price) }}</p></div>
                    </a>
                @empty
                    @foreach ([['Basic service', 'Oil change · chain lube · safety check'], ['Performance tune-up', 'Carb/ECU tune · brake bleed · full inspection'], ['Complete overhaul', 'Engine, suspension and drivetrain refresh']] as [$n, $d])
                        <a href="{{ url('/service/packages') }}" class="group flex items-center justify-between gap-4 rounded-2xl border border-white/10 bg-white/[0.03] p-5 transition hover:border-brand-500/60"><div><h3 class="font-display text-lg font-semibold">{{ $n }}</h3><p class="mt-1 text-sm text-muted">{{ $d }}</p></div><i data-lucide="arrow-right" class="h-5 w-5 text-muted transition group-hover:translate-x-1 group-hover:text-brand-500"></i></a>
                    @endforeach
                @endforelse
            </div>
            <div class="mt-10 flex flex-wrap gap-4 reveal"><a href="{{ url('/service/book') }}" class="btn-primary">Book a service</a><a href="{{ url('/service/packages') }}" class="btn-ghost">View packages</a></div>
        </div>
    </div>
</section>

{{-- ============ WHY US ============ --}}
<section class="py-28">
    <div class="container-x">
        <x-section-heading eyebrow="The Apex difference" title="Why riders <span class='text-outline'>choose us</span>" />
        <div class="grid gap-px overflow-hidden rounded-card border border-white/10 bg-white/10 sm:grid-cols-2 lg:grid-cols-4" data-reveal-group>
            @foreach ($why as $i => [$icon, $t, $d])
                <div class="group relative bg-ink-900 p-8 transition hover:bg-ink-800">
                    <span class="font-display text-6xl font-bold text-white/[0.04] transition group-hover:text-brand-500/20">0{{ $i + 1 }}</span>
                    <span class="mb-6 mt-4 flex h-12 w-12 items-center justify-center rounded-xl bg-brand-500/15 text-brand-400"><i data-lucide="{{ $icon }}" class="h-6 w-6"></i></span>
                    <h3 class="font-display text-xl font-semibold">{{ $t }}</h3>
                    <p class="mt-3 text-sm leading-relaxed text-muted">{{ $d }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ============ GOOGLE REVIEWS ============ --}}
@if (($googleReviews ?? collect())->isNotEmpty())
@php $grAvg = round($googleReviews->avg('rating'), 1); @endphp
<section class=”py-20”>
    <div class=”container-x”>
        <div class=”mb-12 flex flex-col items-center gap-4 text-center sm:flex-row sm:text-left”>
            {{-- Google “G” logo --}}
            <div class=”flex items-center gap-3”>
                <svg class=”h-10 w-10” viewBox=”0 0 48 48”><path d=”M44.5 20H24v8.5h11.7C34.7 33.9 30.1 37 24 37c-7.2 0-13-5.8-13-13s5.8-13 13-13c3.1 0 5.9 1.1 8.1 2.9l6.4-6.4C34.6 4.1 29.6 2 24 2 11.8 2 2 11.8 2 24s9.8 22 22 22c11 0 21-8 21-22 0-1.3-.2-2.7-.5-4z” fill=”#4285F4”/><path d=”M4.6 14.5l7 5.1C13.5 15.5 18.3 12 24 12c3.1 0 5.9 1.1 8.1 2.9l6.4-6.4C34.6 4.1 29.6 2 24 2 15.4 2 8 7.3 4.6 14.5z” fill=”#EA4335”/><path d=”M24 46c5.4 0 10.3-1.8 14.1-5l-6.5-5.5C29.5 37.1 26.9 38 24 38c-6 0-11.1-4-12.9-9.5l-7 5.4C7.6 40.8 15.2 46 24 46z” fill=”#34A853”/><path d=”M44.5 20H24v8.5h11.7c-1 3.2-3 5.8-5.7 7.5l6.5 5.5C40.6 37.6 46 31.4 46 24c0-1.3-.2-2.7-.5-4z” fill=”#FBBC05”/></svg>
                <div>
                    <p class=”font-display text-2xl font-bold”>Google Reviews</p>
                    <div class=”flex items-center gap-2”>
                        <x-rating :value=”$grAvg” :size=”'md'” />
                        <span class=”text-sm text-muted”>{{ $grAvg }} out of 5 · {{ $googleReviews->count() }} reviews</span>
                    </div>
                </div>
            </div>
        </div>
        <div data-swiper-wrap class=”relative”>
            <div class=”swiper” data-swiper='{“slidesPerView”:1,”spaceBetween”:22,”autoplay”:true,”pagination”:true,”breakpoints”:{“768”:{“slidesPerView”:2},”1100”:{“slidesPerView”:3}}}'>
                <div class=”swiper-wrapper pb-14”>
                    @foreach ($googleReviews as $gr)
                        <figure class=”swiper-slide !h-auto”>
                            <div class=”card flex h-full flex-col p-7”>
                                <div class=”flex items-center gap-1”>
                                    @for ($s = 1; $s <= 5; $s++)
                                        <svg class=”h-5 w-5 {{ $s <= $gr->rating ? 'text-amber-400' : 'text-white/15' }}” fill=”currentColor” viewBox=”0 0 24 24”><path d=”m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z”/></svg>
                                    @endfor
                                </div>
                                <blockquote class=”mt-4 line-clamp-5 flex-1 text-sm leading-relaxed text-white/70”>”{{ $gr->body }}”</blockquote>
                                <figcaption class=”mt-6 flex items-center gap-3 border-t border-white/8 pt-5”>
                                    <span class=”flex h-10 w-10 items-center justify-center rounded-full bg-brand-500 text-sm font-bold uppercase”>{{ $gr->initial }}</span>
                                    <span>
                                        <span class=”block text-sm font-semibold”>{{ $gr->reviewer_name }}</span>
                                        <span class=”flex items-center gap-1 text-xs text-muted”>
                                            <svg class=”h-3 w-3” viewBox=”0 0 48 48”><path d=”M44.5 20H24v8.5h11.7C34.7 33.9 30.1 37 24 37c-7.2 0-13-5.8-13-13s5.8-13 13-13c3.1 0 5.9 1.1 8.1 2.9l6.4-6.4C34.6 4.1 29.6 2 24 2 11.8 2 2 11.8 2 24s9.8 22 22 22c11 0 21-8 21-22 0-1.3-.2-2.7-.5-4z” fill=”#4285F4”/><path d=”M4.6 14.5l7 5.1C13.5 15.5 18.3 12 24 12c3.1 0 5.9 1.1 8.1 2.9l6.4-6.4C34.6 4.1 29.6 2 24 2 15.4 2 8 7.3 4.6 14.5z” fill=”#EA4335”/><path d=”M24 46c5.4 0 10.3-1.8 14.1-5l-6.5-5.5C29.5 37.1 26.9 38 24 38c-6 0-11.1-4-12.9-9.5l-7 5.4C7.6 40.8 15.2 46 24 46z” fill=”#34A853”/><path d=”M44.5 20H24v8.5h11.7c-1 3.2-3 5.8-5.7 7.5l6.5 5.5C40.6 37.6 46 31.4 46 24c0-1.3-.2-2.7-.5-4z” fill=”#FBBC05”/></svg>
                                            {{ $gr->source === 'google' ? 'Google Review' : 'Verified' }}
                                            @if ($gr->reviewed_at) · {{ $gr->reviewed_at->diffForHumans() }} @endif
                                        </span>
                                    </span>
                                </figcaption>
                            </div>
                        </figure>
                    @endforeach
                </div>
            </div>
            <div class=”swiper-pagination !bottom-0”></div>
        </div>
    </div>
</section>
@endif

{{-- ============ TESTIMONIALS (product reviews) ============ --}}
@if ($reviews->isNotEmpty())
<section class=”py-20”>
    <div class=”container-x”>
        <x-section-heading eyebrow=”Rider stories” title=”Loved on <span class='text-outline'>every road</span>” />
        <div data-swiper-wrap class=”relative”>
            <div class=”swiper” data-swiper='{“slidesPerView”:1,”spaceBetween”:22,”autoplay”:true,”pagination”:true,”breakpoints”:{“768”:{“slidesPerView”:2},”1100”:{“slidesPerView”:3}}}'>
                <div class=”swiper-wrapper pb-14”>
                    @foreach ($reviews as $r)
                        <figure class=”swiper-slide !h-auto”>
                            <div class=”card flex h-full flex-col p-7”>
                                <x-rating :value=”$r->rating” size=”md” />
                                @if ($r->title)<p class=”mt-5 font-display text-lg font-semibold”>{{ $r->title }}</p>@endif
                                <blockquote class=”mt-3 line-clamp-5 flex-1 text-sm leading-relaxed text-white/70”>”{{ $r->body }}”</blockquote>
                                <figcaption class=”mt-6 flex items-center gap-3 border-t border-white/8 pt-5”><span class=”flex h-10 w-10 items-center justify-center rounded-full bg-brand-500 text-sm font-bold uppercase”>{{ mb_substr($r->user?->name ?? 'R', 0, 1) }}</span><span><span class=”block text-sm font-semibold”>{{ $r->user?->name ?? 'Verified rider' }}</span><span class=”block text-xs text-muted”>Verified customer</span></span></figcaption>
                            </div>
                        </figure>
                    @endforeach
                </div>
            </div>
            <div class=”swiper-pagination !bottom-0”></div>
        </div>
    </div>
</section>
@endif

{{-- ============ CTA ============ --}}
<section class="container-x pb-4 pt-16">
    <div class="relative isolate overflow-hidden rounded-[28px] noise">
        <img src="{{ asset('images/hero/hero-desert-cruiser.jpg') }}" alt="" loading="lazy" class="absolute inset-0 -z-20 h-full w-full object-cover">
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-ink-950 via-ink-950/85 to-brand-900/50"></div>
        <div class="grid gap-10 p-8 sm:p-14 lg:grid-cols-[1.4fr_1fr] lg:items-center lg:p-20">
            <div>
                <p class="eyebrow mb-5">Your move</p>
                <h2 class="display-lg">Own it the <span class="text-outline">smart</span> way</h2>
                <p class="mt-5 max-w-lg text-white/70">Explore our full lineup and spread the cost with easy EMI plans tailored to your budget — then keep it running with our race-grade service center.</p>
            </div>
            <div class="flex flex-col gap-4 sm:flex-row lg:flex-col">
                <a href="{{ url('/bikes') }}" class="btn-primary btn-lg" data-magnetic><i data-lucide="bike" class="h-5 w-5"></i> Explore bikes</a>
                <a href="{{ url('/service/book') }}" class="btn-ghost btn-lg"><i data-lucide="wrench" class="h-5 w-5"></i> Book a service</a>
            </div>
        </div>
    </div>
</section>

{{-- ============ VIDEOS / VLOG ============ --}}
@if (($videos ?? collect())->isNotEmpty())
<section class="container-x py-20">
    <x-section-heading eyebrow="Watch" title="Videos <span class='text-outline'>&amp; vlog</span>" text="Walkarounds, honest reviews and life around the showroom — tap play to watch." :link="url('/videos')" link-label="All videos" />
    <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
        @foreach ($videos as $video)
            @include('storefront.videos._card', ['video' => $video])
        @endforeach
    </div>
</section>
@endif
@endsection
