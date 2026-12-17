@extends('layouts.app')
@section('title', $category ? $category->name.' — Spare Parts' : 'Spare Parts and Accessories')
@section('meta_description', 'Genuine motorcycle spare parts, helmets, oils and accessories with fast delivery across Bangladesh.')
@php
    $q = request()->query();
    $activeCount = collect(['category','brand','bike','price_min','price_max','rating','in_stock','search'])->filter(fn ($k) => filled($q[$k] ?? null))->count();
    $curBike = $q['bike'] ?? null;
    $curBikeBrand = $bikeBrands->first(fn ($b) => $b->bikes->contains('slug', $curBike))?->id;
@endphp
@section('content')
<section class="border-b border-white/8 bg-ink-900/60 py-10">
    <div class="container-x">
        <x-breadcrumb :items="['Spare parts' => $category ? route('parts.index') : null] + ($category ? [$category->name => null] : [])" />
        <h1 class="mt-4 font-display text-3xl font-bold uppercase tracking-tight sm:text-4xl">{{ $category?->name ?? 'Spare parts and accessories' }}</h1>
        <p class="mt-2 max-w-2xl text-sm text-muted">{{ $category?->description ?: 'Genuine parts, riding gear and accessories — filtered to fit your bike.' }}</p>
    </div>
</section>

<div class="container-x py-10" x-data="{ filters: false, bikeBrand: '{{ $curBikeBrand }}' }">
    <div class="grid gap-8 lg:grid-cols-[280px_1fr]">
        {{-- Filters --}}
        <aside class="lg:block" :class="filters ? 'fixed inset-0 z-[70] block overflow-y-auto bg-ink-950 p-6 lg:static lg:p-0' : 'hidden'" x-cloak>
            {{-- desktop: the filter panel is its own scroll area (see data-own-scroll in app.js) --}}
            <form method="GET" action="{{ route('parts.index') }}" data-own-scroll class="space-y-6 lg:sticky lg:top-24 lg:max-h-[calc(100vh-7.5rem)] lg:overflow-y-auto lg:overscroll-contain lg:p-1 lg:pr-3">
                <div class="flex items-center justify-between lg:hidden"><h2 class="font-display text-xl font-bold">Filters</h2><button type="button" class="btn-ghost btn-sm" @click="filters=false">Close</button></div>
                @if (request('sort'))<input type="hidden" name="sort" value="{{ request('sort') }}">@endif
                <div>
                    <label class="label" for="search">Search</label>
                    <input id="search" type="search" name="search" value="{{ request('search') }}" placeholder="Name or SKU" class="field">
                </div>
                <div>
                    <label class="label" for="category">Category</label>
                    <select id="category" name="category" class="field">
                        <option value="">All categories</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->slug }}" @selected(request('category') === $c->slug)>{{ $c->name }}</option>
                            @foreach ($c->children as $ch)<option value="{{ $ch->slug }}" @selected(request('category') === $ch->slug)>&nbsp;&nbsp;— {{ $ch->name }}</option>@endforeach
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="brand">Brand</label>
                    <select id="brand" name="brand" class="field">
                        <option value="">All brands</option>
                        @foreach ($brands as $b)<option value="{{ $b->slug }}" @selected(request('brand') === $b->slug)>{{ $b->name }}</option>@endforeach
                    </select>
                </div>
                <div class="rounded-card border border-white/10 bg-white/[0.03] p-4">
                    <p class="label">Fits my bike</p>
                    <select class="field mb-2" x-model="bikeBrand" aria-label="Bike brand">
                        <option value="">Select bike brand</option>
                        @foreach ($bikeBrands as $bb)@if ($bb->bikes->isNotEmpty())<option value="{{ $bb->id }}">{{ $bb->name }}</option>@endif @endforeach
                    </select>
                    <select name="bike" class="field" :disabled="!bikeBrand" aria-label="Bike model">
                        <option value="">Select model</option>
                        @foreach ($bikeBrands as $bb)
                            @foreach ($bb->bikes as $bike)<option value="{{ $bike->slug }}" x-show="bikeBrand == '{{ $bb->id }}'" @selected($curBike === $bike->slug)>{{ $bike->name }}</option>@endforeach
                        @endforeach
                    </select>
                </div>
                <div>
                    <p class="label">Price (৳)</p>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" min="0" name="price_min" value="{{ request('price_min') }}" placeholder="Min" class="field" aria-label="Minimum price">
                        <input type="number" min="0" name="price_max" value="{{ request('price_max') }}" placeholder="{{ $priceMax ?: 'Max' }}" class="field" aria-label="Maximum price">
                    </div>
                </div>
                <div>
                    <label class="label" for="rating">Rating</label>
                    <select id="rating" name="rating" class="field">
                        <option value="">Any rating</option>
                        @foreach ([4, 3, 2, 1] as $r)<option value="{{ $r }}" @selected((int) request('rating') === $r)>{{ $r }}★ &amp; up</option>@endforeach
                    </select>
                </div>
                <label class="flex cursor-pointer items-center gap-3 text-sm"><input type="checkbox" name="in_stock" value="1" @checked(request()->boolean('in_stock')) class="h-4 w-4 rounded border-white/20 bg-ink-800 text-brand-500 focus:ring-brand-500"> In stock only</label>
                <div class="flex gap-2">
                    <button class="btn-primary flex-1">Apply filters</button>
                    @if ($activeCount)<a href="{{ route('parts.index') }}" class="btn-ghost">Clear</a>@endif
                </div>
            </form>
        </aside>

        {{-- Results --}}
        <div>
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted"><span class="font-semibold text-fg">{{ $products->total() }}</span> product{{ $products->total() === 1 ? '' : 's' }}@if (request('search')) for “{{ request('search') }}”@endif</p>
                <div class="flex items-center gap-3">
                    <button type="button" class="btn-ghost btn-sm lg:hidden" @click="filters=true"><i data-lucide="sliders-horizontal" class="h-4 w-4"></i> Filters @if ($activeCount)<span class="rounded-full bg-brand-500 px-1.5 text-xs">{{ $activeCount }}</span>@endif</button>
                    <form method="GET" action="{{ route('parts.index') }}" class="flex items-center gap-2">
                        @foreach (request()->except(['sort', 'page']) as $k => $v)@if (is_scalar($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif @endforeach
                        <label for="sort" class="sr-only">Sort</label>
                        <select id="sort" name="sort" class="field !py-2" onchange="this.form.submit()">
                            @foreach ($sorts as $k => $label)<option value="{{ $k }}" @selected((request('sort') ?? 'newest') === $k)>{{ $label }}</option>@endforeach
                        </select>
                        <noscript><button class="btn-ghost btn-sm">Sort</button></noscript>
                    </form>
                </div>
            </div>

            @if ($products->isEmpty())
                <x-empty-state icon="search-x" title="No parts found" text="Try removing a filter or searching for something else." action-label="Clear filters" :action-url="route('parts.index')" />
            @else
                <div class="grid grid-cols-2 gap-4 sm:gap-6 xl:grid-cols-3" data-reveal-group>
                    @foreach ($products as $product)
                        <x-product-card :product="$product" :wishlisted="in_array($product->id, $wishlisted)" class="reveal" />
                    @endforeach
                </div>
                <div class="mt-10">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
