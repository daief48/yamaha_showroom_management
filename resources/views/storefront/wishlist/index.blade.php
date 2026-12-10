@extends('layouts.app')
@section('title', 'My wishlist')
@section('content')
<section class="py-16" x-data="wishlistPage()">
    <div class="container-x">
        <x-breadcrumb :items="['Wishlist' => null]" class="mb-6" />
        <h1 class="display-lg mb-10">My <span class="text-gradient">wishlist</span></h1>

        <div x-show="remaining === 0" x-cloak>
            <x-empty-state icon="heart" title="Your wishlist is empty" text="Tap the heart on any bike or part to save it here." action-label="Browse bikes" :action-url="route('bikes.index')" />
        </div>

        @if ($bikes->count())
            <h2 class="mb-5 font-display text-2xl font-bold">Bikes</h2>
            <div class="mb-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($bikes as $bike)
                    <div data-wish-item class="space-y-3">
                        <x-bike-card :bike="$bike" :wishlisted="true" />
                        <button type="button" class="btn-ghost btn-sm btn-block" @click="remove($event, 'bike', {{ $bike->id }})"><i data-lucide="trash-2" class="h-4 w-4"></i> Remove</button>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($products->count())
            <h2 class="mb-5 font-display text-2xl font-bold">Parts &amp; accessories</h2>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($products as $product)
                    <div data-wish-item class="space-y-3">
                        <x-product-card :product="$product" :wishlisted="true" />
                        <div class="grid grid-cols-2 gap-2">
                            @if ($product->stock > 0)<button type="button" class="btn-primary btn-sm" @click="moveToCart($event, {{ $product->id }})"><i data-lucide="shopping-cart" class="h-4 w-4"></i> Move to cart</button>
                            @else<span class="btn-ghost btn-sm justify-center opacity-60">Out of stock</span>@endif
                            <button type="button" class="btn-ghost btn-sm" @click="remove($event, 'product', {{ $product->id }})"><i data-lucide="trash-2" class="h-4 w-4"></i> Remove</button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('wishlistPage', () => ({
        remaining: {{ $bikes->count() + $products->count() }},
        drop(ev) { const item = ev.target.closest('[data-wish-item]'); item?.remove(); this.remaining = document.querySelectorAll('[data-wish-item]').length; },
        async remove(ev, type, id) {
            const d = await window.api.post('{{ route('wishlist.toggle') }}', { type, id });
            if (d.count !== undefined) Alpine.store('wishlist').count = d.count;
            this.drop(ev); window.toast('info', d.message || 'Removed from wishlist');
        },
        async moveToCart(ev, id) {
            const el = ev.target;
            const c = await window.api.post('{{ url('/cart/add') }}', { id, type: 'product', qty: 1 });
            const d = await window.api.post('{{ route('wishlist.toggle') }}', { type: 'product', id });
            if (d.count !== undefined) Alpine.store('wishlist').count = d.count;
            this.drop({ target: el }); window.toast('success', c.message || 'Moved to cart'); window.cart?.added(c.count);
        },
    }));
});
</script>
@endpush
