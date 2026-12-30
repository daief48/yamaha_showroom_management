@php
    $siteName = setting('site_name', 'Apex Motors');
    $user = auth()->user();
    $pageTitle = trim($__env->yieldContent('title')) ?: 'Dashboard';
    $logout = Route::has('logout') ? route('logout') : url('/logout');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $pageTitle }} · Admin — {{ $siteName }}</title>
    <link rel="icon" href="{{ setting('site_favicon') ? asset_url(setting('site_favicon')) : asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-icon.png') }}">
    <script>document.documentElement.classList.add('js')</script>
    <script>
        // Admin theme (light default) — set before paint to avoid a flash, persisted in localStorage.
        (function () {
            var el = document.documentElement;
            var t;
            try { t = localStorage.getItem('admin-theme'); } catch (e) {}
            if (t !== 'light' && t !== 'dark') { t = 'light'; }
            el.setAttribute('data-admin-theme', t);
            window.toggleAdminTheme = function () {
                var next = el.getAttribute('data-admin-theme') === 'light' ? 'dark' : 'light';
                el.setAttribute('data-admin-theme', next);
                try { localStorage.setItem('admin-theme', next); } catch (e) {}
                window.dispatchEvent(new CustomEvent('admin-theme-change', { detail: { theme: next } }));
            };
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-ink-950" data-no-transition x-data="adminShell" @keydown.escape.window="sidebar=false">
    {{-- sidebar --}}
    <div x-cloak x-show="sidebar" class="fixed inset-0 z-40 bg-black/70 backdrop-blur-sm lg:hidden" x-transition.opacity @click="sidebar=false"></div>
    <aside class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-white/8 bg-ink-900 transition-all duration-300 lg:translate-x-0"
           :class="[sidebar && '!translate-x-0', collapsed ? 'lg:w-[84px]' : 'lg:w-72']">
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-white/8 px-5">
            <a href="{{ url('/admin') }}" class="text-white" :class="collapsed && 'lg:hidden'">@include('partials.logo')</a>
            <a href="{{ url('/admin') }}" class="hidden text-white" :class="collapsed && 'lg:!block'"><img src="{{ asset('images/logo-icon.png') }}" alt="{{ $siteName }}" class="h-9 w-9 object-contain"></a>
            <button type="button" class="text-muted lg:hidden" @click="sidebar=false" aria-label="Close sidebar"><i data-lucide="x" class="h-5 w-5"></i></button>
        </div>
        @include('partials.admin-sidebar')
        <div class="shrink-0 border-t border-white/8 p-3">
            <a href="{{ url('/') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-white/60 transition hover:bg-white/5 hover:text-white" :class="collapsed && 'lg:justify-center'"><i data-lucide="external-link" class="h-[18px] w-[18px]"></i><span :class="collapsed && 'lg:hidden'">View storefront</span></a>
        </div>
    </aside>

    <div class="transition-all duration-300" :class="collapsed ? 'lg:pl-[84px]' : 'lg:pl-72'">
        {{-- topbar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-white/8 bg-ink-950/80 px-4 backdrop-blur-xl sm:px-6">
            <button type="button" class="flex h-10 w-10 items-center justify-center rounded-xl text-white/80 hover:bg-white/5 lg:hidden" @click="sidebar=true" aria-label="Open sidebar"><i data-lucide="menu" class="h-5 w-5"></i></button>
            <button type="button" class="hidden h-10 w-10 items-center justify-center rounded-xl text-white/60 hover:bg-white/5 hover:text-white lg:flex" @click="toggleCollapse()" aria-label="Collapse sidebar"><i data-lucide="panel-left" class="h-5 w-5"></i></button>

            <nav class="min-w-0 flex-1" aria-label="Breadcrumb">
                @hasSection('breadcrumbs')
                    @yield('breadcrumbs')
                @else
                    <ol class="flex items-center gap-2 text-sm text-muted"><li><a href="{{ url('/admin') }}" class="hover:text-white">Admin</a></li><li class="text-white/20">/</li><li class="truncate font-medium text-white">{{ $pageTitle }}</li></ol>
                @endif
            </nav>

            {{-- theme toggle --}}
            <button type="button" onclick="window.toggleAdminTheme()" class="flex h-10 w-10 items-center justify-center rounded-xl text-white/70 transition hover:bg-white/5 hover:text-white" aria-label="Toggle light / dark theme" title="Toggle light / dark theme">
                <i data-lucide="sun" class="theme-icon-sun h-5 w-5"></i>
                <i data-lucide="moon" class="theme-icon-moon h-5 w-5"></i>
            </button>

            {{-- notifications --}}
            <div class="relative" x-data="notificationCenter({{ (int) ($adminUnread ?? 0) }})" @click.outside="open=false">
                <button type="button" @click="open=!open" class="relative flex h-10 w-10 items-center justify-center rounded-xl text-white/70 transition hover:bg-white/5 hover:text-white" aria-label="Notifications">
                    <i data-lucide="bell" class="h-5 w-5"></i>
                    <span x-show="unread>0" x-text="unread>9?'9+':unread" class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-brand-500 px-1 text-[10px] font-bold"></span>
                </button>
                <div x-cloak x-show="open" x-transition.origin.top.right.duration.200ms class="fixed inset-x-3 top-[68px] z-50 overflow-hidden rounded-2xl border border-white/10 bg-ink-800 shadow-2xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-full sm:mt-3 sm:w-96">
                    <div class="flex items-center justify-between border-b border-white/8 px-5 py-4">
                        <p class="font-display font-semibold">Notifications</p>
                        @if (Route::has('admin.notifications.read-all'))
                            <button type="button" class="text-xs text-brand-400 hover:underline" @click="markAll('{{ route('admin.notifications.read-all') }}')">Mark all read</button>
                        @endif
                    </div>
                    <ul class="max-h-96 divide-y divide-white/5 overflow-y-auto">
                        @forelse (($adminNotifications ?? collect()) as $n)
                            <li>
                                <a href="{{ $n->url ?: '#' }}" class="flex gap-3 px-5 py-3.5 transition hover:bg-white/5">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $n->read_at ? 'bg-white/15' : 'bg-brand-500' }}" @unless($n->read_at) data-notif-unread @endunless></span>
                                    <span class="min-w-0"><span class="block truncate text-sm font-medium">{{ $n->title }}</span><span class="line-clamp-2 text-xs text-muted">{{ $n->body }}</span><span class="mt-1 block text-[11px] text-white/30">{{ $n->created_at?->diffForHumans() }}</span></span>
                                </a>
                            </li>
                        @empty
                            <li class="px-5 py-10 text-center text-sm text-muted"><i data-lucide="bell-off" class="mx-auto mb-2 h-6 w-6"></i>You're all caught up.</li>
                        @endforelse
                    </ul>
                    @if (Route::has('admin.notifications.index'))
                        <a href="{{ route('admin.notifications.index') }}" class="block border-t border-white/8 px-5 py-3 text-center text-xs font-semibold uppercase tracking-wider text-muted hover:text-white">View all</a>
                    @endif
                </div>
            </div>

            {{-- profile --}}
            <div class="relative" x-data="{ open: false }" @click.outside="open=false">
                <button type="button" @click="open=!open" class="flex items-center gap-3 rounded-xl py-1 pl-1 pr-2 transition hover:bg-white/5" aria-haspopup="true">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-500 text-sm font-bold uppercase">{{ mb_substr($user?->name ?? 'A', 0, 1) }}</span>
                    <span class="hidden text-left sm:block"><span class="block text-sm font-medium leading-tight">{{ $user?->name }}</span><span class="block text-[11px] capitalize leading-tight text-muted">{{ str_replace('_', ' ', $user?->role?->slug ?? $user?->role?->name ?? 'admin') }}</span></span>
                    <i data-lucide="chevron-down" class="hidden h-4 w-4 text-muted sm:block"></i>
                </button>
                <div x-cloak x-show="open" x-transition.origin.top.right.duration.200ms class="absolute right-0 top-full mt-3 w-56 overflow-hidden rounded-2xl border border-white/10 bg-ink-800 p-2 shadow-2xl">
                    <a href="{{ url('/dashboard') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-white/80 hover:bg-white/5"><i data-lucide="user" class="h-4 w-4 text-muted"></i>My account</a>
                    <a href="{{ url('/') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-white/80 hover:bg-white/5"><i data-lucide="store" class="h-4 w-4 text-muted"></i>Storefront</a>
                    <div class="hairline my-1"></div>
                    <form method="POST" action="{{ $logout }}">@csrf<button class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-white/80 hover:bg-white/5"><i data-lucide="log-out" class="h-4 w-4 text-muted"></i>Log out</button></form>
                </div>
            </div>
        </header>

        <main id="main" class="p-4 sm:p-6 lg:p-8">
            @yield('content')
        </main>
    </div>

    <x-toast />
    @include('partials.flash')
    @if ($errors->any() && ! session('error'))<div data-flash data-type="error" data-message="{{ $errors->first() }}" hidden></div>@endif
    @stack('scripts')
</body>
</html>
