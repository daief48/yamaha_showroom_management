{{-- <x-bike-card :bike="$bike" :wishlisted="false" /> — expects App\Models\Bike (brand relation recommended). Links to /bikes/{slug}. --}}
@props(['bike', 'wishlisted' => false, 'compared' => false])
@php
    $price = (float) $bike->price; $final = $bike->final_price ?? $price;
    $inStock = (int) $bike->stock > 0;
    $isUsed = ($bike->condition?->value ?? $bike->condition) === 'used';
    $chips = array_filter([
        $bike->engine_cc ? $bike->engine_cc.' cc' : null,
        $bike->power ?: null,
        $bike->top_speed ? $bike->top_speed.(is_numeric($bike->top_speed) ? ' km/h' : '') : null,
        $bike->transmission ?: null,
    ]);
@endphp
<article {{ $attributes->merge(['class' => 'group card card-hover relative flex h-full flex-col overflow-hidden']) }}>
    <div class="relative aspect-[4/3] overflow-hidden bg-ink-800">
        <a href="{{ url('/bikes/'.$bike->slug) }}" class="block h-full" aria-label="{{ $bike->name }}">
            <img src="{{ $bike->thumbnail_url ?? asset_url($bike->thumbnail, 'bike') }}" alt="{{ $bike->name }}" loading="lazy" class="h-full w-full object-cover transition duration-[900ms] ease-out group-hover:scale-110">
            <div class="absolute inset-0 bg-gradient-to-t from-ink-900 via-transparent to-transparent opacity-80"></div>
        </a>
        <div class="absolute left-4 top-4 flex flex-wrap gap-2">
            @if ($bike->has_discount ?? false)<x-badge color="solid">-{{ $bike->discount_percent }}%</x-badge>@endif
            @if ($isUsed)<x-badge color="white">Pre-owned</x-badge>@endif
            @if (! $inStock)<x-badge color="gray">Sold out</x-badge>@elseif ((int) $bike->stock <= 2)<x-badge color="amber">Only {{ $bike->stock }} left</x-badge>@endif
        </div>
        <x-wishlist-button type="bike" :id="$bike->id" :active="$wishlisted" class="absolute right-4 top-4" />
        <button type="button" data-compare data-slug="{{ $bike->slug }}" data-id="{{ $bike->id }}" data-name="{{ $bike->name }}" data-image="{{ $bike->thumbnail_url }}" aria-pressed="{{ $compared ? 'true' : 'false' }}"
            class="absolute right-16 top-4 z-10 flex h-10 items-center gap-1.5 rounded-full bg-ink-950/60 px-3 text-xs font-semibold backdrop-blur transition hover:bg-ink-950/80 [&.is-active]:bg-brand-500 {{ $compared ? 'is-active' : '' }}">
            <i data-lucide="git-compare" class="h-4 w-4"></i><span data-compare-label>{{ $compared ? 'Added' : 'Compare' }}</span>
        </button>
    </div>
    <div class="flex flex-1 flex-col p-5">
        <p class="text-[11px] font-semibold uppercase tracking-[0.25em] text-brand-500">{{ $bike->brand?->name ?? 'Motorcycle' }}@if($bike->model_year) · {{ $bike->model_year }}@endif</p>
        <h3 class="mt-1.5 font-display text-xl font-bold leading-tight"><a href="{{ url('/bikes/'.$bike->slug) }}" class="transition hover:text-brand-400">{{ $bike->name }}</a></h3>
        @if ($chips)
            <ul class="mt-4 flex flex-wrap gap-1.5">@foreach (array_slice($chips, 0, 4) as $c)<li class="rounded-full border border-white/10 bg-white/[0.03] px-2.5 py-1 text-[11px] text-white/70">{{ $c }}</li>@endforeach</ul>
        @endif
        <div class="mt-auto flex items-end justify-between pt-6">
            <div>
                @if ($bike->has_discount ?? false)<p class="text-xs text-muted line-through">{{ money($price) }}</p>@endif
                <p class="font-display text-2xl font-bold tracking-tight">{{ money($final) }}</p>
            </div>
            <a href="{{ url('/bikes/'.$bike->slug) }}" class="flex h-11 w-11 items-center justify-center rounded-full border border-white/15 transition group-hover:border-brand-500 group-hover:bg-brand-500" aria-label="View {{ $bike->name }}"><i data-lucide="arrow-up-right" class="h-5 w-5"></i></a>
        </div>
    </div>
</article>
