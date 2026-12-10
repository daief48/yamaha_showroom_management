{{-- <x-product-card :product="$product" :wishlisted="false" /> — App\Models\Product. Links /parts/{slug}; add-to-cart posts {id,type:'product',qty:1} to /cart/add and opens the cart drawer. --}}
@props(['product', 'wishlisted' => false])
@php
    $price = (float) $product->price; $final = $product->final_price ?? $price;
    $stock = (int) $product->stock;
    $low = $stock > 0 && $stock <= (int) ($product->low_stock_threshold ?? 5);
@endphp
<article {{ $attributes->merge(['class' => 'group card card-hover relative flex h-full flex-col overflow-hidden']) }}>
    <div class="relative aspect-square overflow-hidden bg-ink-800">
        <a href="{{ url('/parts/'.$product->slug) }}" class="block h-full" aria-label="{{ $product->name }}">
            <img src="{{ $product->thumbnail_url ?? asset_url($product->thumbnail, 'product') }}" alt="{{ $product->name }}" loading="lazy" class="h-full w-full object-cover transition duration-[900ms] ease-out group-hover:scale-110">
        </a>
        <div class="absolute left-3 top-3 flex flex-wrap gap-2">
            @if ($product->has_discount ?? false)<x-badge color="solid">-{{ $product->discount_percent }}%</x-badge>@endif
            @if ($stock <= 0)<x-badge color="gray">Out of stock</x-badge>@elseif ($low)<x-badge color="amber">Low stock</x-badge>@endif
        </div>
        <x-wishlist-button type="product" :id="$product->id" :active="$wishlisted" class="absolute right-3 top-3" />
    </div>
    <div class="flex flex-1 flex-col p-4">
        <p class="text-[11px] font-semibold uppercase tracking-[0.2em] text-muted">{{ $product->brand?->name ?? 'Genuine part' }}</p>
        <h3 class="mt-1 line-clamp-2 min-h-[2.6rem] text-sm font-semibold leading-snug"><a href="{{ url('/parts/'.$product->slug) }}" class="transition hover:text-brand-400">{{ $product->name }}</a></h3>
        <div class="mt-auto flex items-center justify-between gap-3 pt-4">
            <div>
                @if ($product->has_discount ?? false)<p class="text-[11px] text-muted line-through">{{ money($price) }}</p>@endif
                <p class="font-display text-lg font-bold">{{ money($final) }}</p>
            </div>
            <button type="button" @disabled($stock <= 0) data-add-to-cart data-type="product" data-id="{{ $product->id }}" data-qty="1" aria-label="Add {{ $product->name }} to cart"
                class="flex h-10 w-10 items-center justify-center rounded-full bg-white text-ink-950 transition hover:bg-brand-500 hover:text-white disabled:pointer-events-none disabled:opacity-30 [&.is-loading]:animate-pulse"><i data-lucide="shopping-bag" class="h-4 w-4"></i></button>
        </div>
    </div>
</article>
