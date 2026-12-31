@php
    $links = [
        ['Bikes', url('/bikes'), 'bikes*', [['Browse all bikes', url('/bikes'), 'Explore the full lineup'], ['Compare bikes', url('/compare'), 'Side-by-side specs'], ['Watch videos', url('/videos'), 'See them in action']]],
        ['Spare Parts', url('/parts'), 'parts*', null],
        ['Service', url('/service'), 'service*', [['Service center', url('/service'), 'Certified workshop'], ['Packages', url('/service/packages'), 'Transparent pricing'], ['Book a service', url('/service/book'), 'Pick a slot online']]],
        ['Videos', url('/videos'), 'videos*', null],
        ['About', url('/about'), 'about', null],
        ['Contact', url('/contact'), 'contact', null],
    ];
    // Top utility strip (above the navbar): showroom location + phone.
    $barPhone = setting('showroom_phone', setting('phone', '+880 1700-000000'));
    $barAddress = setting('showroom_address', setting('address', '123 Speedway Avenue, Tejgaon, Dhaka 1208'));
    $user = auth()->user();
    // Staff/admins are never treated as a logged-in customer on the storefront — the admin
    // panel is a completely separate session. Show them the guest UI here.
    $isStaff = $user && method_exists($user, 'isAdmin') && $user->isAdmin();
    $storeUser = $isStaff ? null : $user;
    $logout = Route::has('logout') ? route('logout') : url('/logout');
@endphp
<header class="fixed inset-x-0 top-0 z-50 transition-all duration-500"
        :class="scrolled ? 'bg-ink-950/75 backdrop-blur-xl border-b border-white/8 shadow-[0_10px_40px_-20px_rgba(0,0,0,.9)]' : 'bg-transparent border-b border-transparent [text-shadow:0_1px_12px_rgba(0,0,0,.35)]'"
        @mouseleave="mega=null">
    {{-- Top utility strip: location + phone. Collapses away once the page is scrolled. --}}
    <div class="overflow-hidden border-b border-white/10 bg-ink-950/50 backdrop-blur-md transition-all duration-500 motion-reduce:transition-none"
         :class="scrolled ? 'max-h-0 border-transparent opacity-0' : 'max-h-12 opacity-100'">
        <div class="container-x flex h-9 items-center justify-between gap-3 text-[11px] sm:text-xs">
            <span class="flex min-w-0 items-center gap-1.5 text-white/70">
                <i data-lucide="map-pin" class="h-3.5 w-3.5 shrink-0 text-brand-500"></i>
                <span class="truncate">{{ $barAddress }}</span>
            </span>
            <a href="tel:{{ preg_replace('/[^\d+]/', '', $barPhone) }}" class="flex shrink-0 items-center gap-1.5 font-medium text-white/85 transition hover:text-white">
                <i data-lucide="phone" class="h-3.5 w-3.5 shrink-0 text-brand-500"></i>
                <span>{{ $barPhone }}</span>
            </a>
        </div>
    </div>
    <div class="container-x flex items-center justify-between transition-all duration-500" :class="scrolled ? 'h-16' : 'h-20'">
        <a href="{{ url('/') }}" class="origin-left text-white transition-transform duration-500 motion-reduce:transition-none" :class="scrolled ? 'scale-90' : 'scale-100'" aria-label="{{ setting('site_name', 'Apex Motors') }} home">@include('partials.logo', ['imgClass' => 'h-14 w-auto', 'textClass' => 'font-display text-2xl font-bold uppercase tracking-tight'])</a>

        <nav class="hidden items-center gap-1 lg:flex" aria-label="Primary">
            @foreach ($links as [$label, $href, $pattern, $children])
                <div class="relative" @if($children) @mouseenter="mega='{{ $label }}'" @endif>
                    <a href="{{ $href }}" class="link-underline relative rounded-full px-4 py-2 text-[13px] font-medium uppercase tracking-[0.14em] transition {{ request()->is($pattern) ? 'text-white' : 'text-white/70 hover:text-white' }}">
                        {{ $label }}
                        @if(request()->is($pattern))<span class="absolute inset-x-4 -bottom-0.5 h-0.5 bg-brand-500"></span>@endif
                    </a>
                    @if ($children)
                        <div x-cloak x-show="mega==='{{ $label }}'" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 translate-y-3" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition duration-150" x-transition:leave-end="opacity-0 translate-y-2"
                             class="absolute left-1/2 top-full w-72 -translate-x-1/2 pt-4">
                            <div class="glass-strong rounded-2xl p-2 shadow-2xl">
                                @foreach ($children as [$cl, $ch, $cd])
                                    <a href="{{ $ch }}" class="group flex items-center justify-between rounded-xl px-4 py-3 transition hover:bg-white/5">
                                        <span><span class="block text-sm font-semibold">{{ $cl }}</span><span class="block text-xs text-muted">{{ $cd }}</span></span>
                                        <i data-lucide="arrow-up-right" class="h-4 w-4 text-muted transition group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-brand-500"></i>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </nav>

        <div class="flex items-center gap-1 sm:gap-2">
            <button type="button" class="flex h-10 w-10 items-center justify-center rounded-full text-white/80 transition hover:bg-white/10 hover:text-white" @click="search=true; $nextTick(()=>document.getElementById('site-search').focus())" aria-label="Search"><i data-lucide="search" class="h-[18px] w-[18px]"></i></button>
            <a href="{{ url('/wishlist') }}" class="relative hidden h-10 w-10 items-center justify-center rounded-full text-white/80 transition hover:bg-white/10 hover:text-white sm:flex" aria-label="Wishlist">
                <i data-lucide="heart" class="h-[18px] w-[18px]"></i>
                <span data-wishlist-count="{{ $navWishlistCount ?? 0 }}" x-cloak x-show="$store.wishlist.count>0" x-text="$store.wishlist.count" class="absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-brand-500 px-1 text-[10px] font-bold"></span>
            </a>
            <button type="button" class="relative flex h-10 w-10 items-center justify-center rounded-full text-white/80 transition hover:bg-white/10 hover:text-white" @click="$store.cart.show()" aria-label="Open cart">
                <i data-lucide="shopping-bag" class="h-[18px] w-[18px]"></i>
                <span data-cart-count="{{ $navCartCount ?? 0 }}" x-cloak x-show="$store.cart.count>0" x-text="$store.cart.count" class="absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-brand-500 px-1 text-[10px] font-bold"></span>
            </button>

            {{-- notifications (signed-in customers only) --}}
            @if ($storeUser)
                @php $navUnread = $storeUser->unreadNotifications()->count(); @endphp
                <a href="{{ route('customer.notifications.index') }}" class="relative flex h-10 w-10 items-center justify-center rounded-full text-white/80 transition hover:bg-white/10 hover:text-white"
                   aria-label="Notifications{{ $navUnread ? ' ('.$navUnread.' unread)' : '' }}">
                    <i data-lucide="bell" class="h-[18px] w-[18px]"></i>
                    @if ($navUnread)
                        <span class="absolute right-0.5 top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-brand-500 px-1 text-[10px] font-bold">{{ $navUnread > 9 ? '9+' : $navUnread }}</span>
                    @endif
                </a>
            @endif

            {{-- user --}}
            <div class="relative hidden sm:block" @click.outside="userMenu=false">
                @if ($storeUser)
                    <button type="button" @click="userMenu=!userMenu" class="flex h-10 items-center gap-2 rounded-full border border-white/10 bg-white/5 pl-1 pr-3 transition hover:bg-white/10" aria-haspopup="true" :aria-expanded="userMenu">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-500 text-xs font-bold uppercase">{{ mb_substr($storeUser->name, 0, 1) }}</span>
                        <span class="max-w-[90px] truncate text-xs font-medium">{{ explode(' ', $storeUser->name)[0] }}</span>
                        <i data-lucide="chevron-down" class="h-3.5 w-3.5 text-muted"></i>
                    </button>
                    <div x-cloak x-show="userMenu" x-transition.origin.top.right.duration.200ms class="glass-strong absolute right-0 top-full mt-3 w-60 overflow-hidden rounded-2xl p-2 shadow-2xl">
                        <div class="px-3 py-2"><p class="truncate text-sm font-semibold">{{ $storeUser->name }}</p><p class="truncate text-xs text-muted">{{ $storeUser->email }}</p></div>
                        <div class="hairline my-1"></div>
                        @foreach ([['layout-dashboard', 'Dashboard', '/dashboard'], ['warehouse', 'My Garage', '/garage'], ['heart', 'Wishlist', '/wishlist'], ['package-search', 'Track Order', '/orders/track']] as [$ic, $lb, $ur])
                            <a href="{{ url($ur) }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-white/80 transition hover:bg-white/5 hover:text-white"><i data-lucide="{{ $ic }}" class="h-4 w-4 text-muted"></i>{{ $lb }}</a>
                        @endforeach
                        <div class="hairline my-1"></div>
                        <form method="POST" action="{{ $logout }}">@csrf<button class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-white/80 transition hover:bg-white/5 hover:text-white"><i data-lucide="log-out" class="h-4 w-4 text-muted"></i>Log out</button></form>
                    </div>
                @else
                    <div class="flex items-center gap-2">
                        <a href="{{ url('/login') }}" class="px-3 text-[13px] font-medium uppercase tracking-wider text-white/70 transition hover:text-white">Login</a>
                        <a href="{{ url('/register') }}" class="btn-primary btn-sm">Register</a>
                    </div>
                @endif
            </div>

            <button type="button" class="flex h-10 w-10 items-center justify-center rounded-full text-white lg:hidden" @click="mobile=true" aria-label="Open menu"><i data-lucide="menu" class="h-6 w-6"></i></button>
        </div>
    </div>

    {{-- search overlay --}}
    <div x-cloak x-show="search" x-transition.opacity class="fixed inset-0 z-[60] flex items-start justify-center bg-ink-950/90 px-5 pt-[18vh] backdrop-blur-xl" @click.self="search=false" x-data="{ target: 'bikes' }">
        <form :action="target==='bikes' ? '{{ url('/bikes') }}' : '{{ url('/parts') }}'" method="GET" class="w-full max-w-2xl" role="search">
            <div class="mb-4 flex gap-2 text-xs font-semibold uppercase tracking-widest">
                <button type="button" @click="target='bikes'" :class="target==='bikes' ? 'bg-brand-500 text-white' : 'bg-white/5 text-muted'" class="rounded-full px-4 py-2 transition">Bikes</button>
                <button type="button" @click="target='parts'" :class="target==='parts' ? 'bg-brand-500 text-white' : 'bg-white/5 text-muted'" class="rounded-full px-4 py-2 transition">Spare parts</button>
                <button type="button" class="ml-auto text-muted hover:text-white" @click="search=false" aria-label="Close search"><i data-lucide="x" class="h-5 w-5"></i></button>
            </div>
            <div class="flex items-center gap-4 border-b-2 border-white/20 pb-4 focus-within:border-brand-500">
                <i data-lucide="search" class="h-7 w-7 text-muted"></i>
                <input id="site-search" type="search" name="search" placeholder="Search bikes, brands, parts…" class="w-full bg-transparent font-display text-2xl outline-none placeholder:text-white/30 sm:text-4xl" autocomplete="off">
            </div>
            <p class="mt-4 text-xs text-muted">Press Enter to search · Esc to close</p>
        </form>
    </div>
</header>

{{-- full-screen mobile menu --}}
<div x-cloak x-show="mobile" class="fixed inset-0 z-[70] overflow-y-auto bg-ink-950 lg:hidden" x-transition:enter="transition duration-500 ease-[cubic-bezier(.16,1,.3,1)]" x-transition:enter-start="opacity-0 -translate-y-6" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition duration-300" x-transition:leave-end="opacity-0 -translate-y-4" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-grid opacity-40"></div>
    <div class="absolute -right-32 -top-32 h-96 w-96 rounded-full bg-brand-500/20 blur-[120px]"></div>
    <div class="container-x relative flex min-h-full flex-col pb-10">
        <div class="flex h-20 items-center justify-between">
            <a href="{{ url('/') }}" class="text-white">@include('partials.logo', ['imgClass' => 'h-12 w-auto'])</a>
            <button type="button" @click="mobile=false" class="flex h-10 w-10 items-center justify-center rounded-full border border-white/15" aria-label="Close menu"><i data-lucide="x" class="h-5 w-5"></i></button>
        </div>
        <nav class="mt-6 flex flex-1 flex-col gap-1" aria-label="Mobile">
            @foreach ($links as $i => [$label, $href])
                <a href="{{ $href }}" x-show="mobile" x-transition:enter="transition duration-700 ease-[cubic-bezier(.16,1,.3,1)]" x-transition:enter-start="opacity-0 translate-y-8" x-transition:enter-end="opacity-100 translate-y-0" style="transition-delay: {{ 80 + $i * 60 }}ms"
                   class="flex items-baseline justify-between border-b border-white/8 py-4 font-display text-4xl font-bold uppercase tracking-tight {{ request()->is($links[$i][2]) ? 'text-brand-500' : 'text-white' }}">
                    {{ $label }}<span class="text-xs font-normal tracking-widest text-muted">0{{ $i + 1 }}</span>
                </a>
            @endforeach
        </nav>
        <div class="mt-8 grid grid-cols-2 gap-3">
            @if ($storeUser)
                <a href="{{ url('/dashboard') }}" class="btn-ghost">Dashboard</a>
                <form method="POST" action="{{ $logout }}">@csrf<button class="btn-primary btn-block">Log out</button></form>
                <a href="{{ route('customer.notifications.index') }}" class="btn-ghost col-span-2"><i data-lucide="bell" class="h-4 w-4"></i> Notifications</a>
            @else
                <a href="{{ url('/login') }}" class="btn-ghost">Login</a>
                <a href="{{ url('/register') }}" class="btn-primary">Register</a>
            @endif
            <a href="{{ url('/wishlist') }}" class="btn-ghost col-span-2"><i data-lucide="heart" class="h-4 w-4"></i> Wishlist</a>
        </div>
    </div>
</div>
