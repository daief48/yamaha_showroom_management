{{-- Cart drawer. Data from GET /cart/mini => { items:[{id,name,image,url,qty,price_formatted|price,line_total_formatted?,variant?}], subtotal_formatted|subtotal, count } --}}
<div x-cloak x-show="$store.cart.open" class="fixed inset-0 z-[80]" role="dialog" aria-modal="true" aria-label="Shopping cart">
    <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" x-show="$store.cart.open" x-transition.opacity.duration.300ms @click="$store.cart.open=false"></div>
    <aside class="absolute inset-y-0 right-0 flex w-full max-w-md flex-col border-l border-white/10 bg-ink-900 shadow-2xl"
           x-show="$store.cart.open" x-transition:enter="transition duration-500 ease-[cubic-bezier(.16,1,.3,1)]" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition duration-300 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full">
        <div class="flex items-center justify-between border-b border-white/8 px-6 py-5">
            <h2 class="font-display text-xl font-bold uppercase tracking-wide">Your cart <span class="text-muted" x-show="$store.cart.count>0" x-text="'(' + $store.cart.count + ')'"></span></h2>
            <button type="button" class="flex h-9 w-9 items-center justify-center rounded-full border border-white/10 transition hover:bg-white/10" @click="$store.cart.open=false" aria-label="Close cart"><i data-lucide="x" class="h-4 w-4"></i></button>
        </div>

        <div class="flex-1 overflow-y-auto px-6 py-4">
            <template x-if="$store.cart.loading && !$store.cart.loaded">
                <div class="space-y-4"><div class="skeleton h-24"></div><div class="skeleton h-24"></div><div class="skeleton h-24"></div></div>
            </template>
            <template x-if="$store.cart.loaded && $store.cart.items.length===0">
                <div class="flex h-full flex-col items-center justify-center text-center">
                    <span class="mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-white/5 text-muted"><i data-lucide="shopping-bag" class="h-9 w-9"></i></span>
                    <p class="font-display text-lg font-semibold">Your cart is empty</p>
                    <p class="mt-1 text-sm text-muted">Gear up with genuine parts and accessories.</p>
                    <a href="{{ url('/parts') }}" class="btn-primary mt-6" @click="$store.cart.open=false">Shop spare parts</a>
                </div>
            </template>
            <ul class="divide-y divide-white/8" x-show="$store.cart.items.length>0">
                <template x-for="item in $store.cart.items" :key="item.id">
                    <li class="flex gap-4 py-4">
                        <a :href="item.url || '#'" class="h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-ink-800"><img :src="item.image || '{{ asset('images/placeholder.svg') }}'" :alt="item.name" class="h-full w-full object-cover" loading="lazy"></a>
                        <div class="min-w-0 flex-1">
                            <a :href="item.url || '#'" class="line-clamp-2 text-sm font-semibold leading-snug hover:text-brand-400" x-text="item.name"></a>
                            <p class="mt-1 text-xs text-muted">Qty <span x-text="item.qty"></span> × <span x-text="item.price_formatted || item.price"></span></p>
                            <p class="mt-1 text-sm font-bold" x-text="item.line_total_formatted || item.line_total || ''"></p>
                        </div>
                    </li>
                </template>
            </ul>
        </div>

        <div class="space-y-3 border-t border-white/8 bg-ink-950/60 px-6 py-5" x-show="$store.cart.items.length>0">
            <div class="flex items-center justify-between text-sm"><span class="text-muted">Subtotal</span><span class="font-display text-xl font-bold" x-text="$store.cart.subtotal"></span></div>
            <p class="text-xs text-muted">Shipping and coupons are calculated at checkout.</p>
            <a href="{{ url('/checkout') }}" class="btn-primary btn-block btn-lg">Checkout <i data-lucide="arrow-right" class="h-4 w-4"></i></a>
            <a href="{{ url('/cart') }}" class="btn-ghost btn-block">View full cart</a>
        </div>
    </aside>
</div>
