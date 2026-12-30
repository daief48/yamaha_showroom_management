@php $siteName = setting('site_name', 'Apex Motors'); @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0a0a0b">
    <title>{{ trim($__env->yieldContent('title')) ?: 'Welcome' }} — {{ $siteName }}</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" href="{{ setting('site_favicon') ? asset_url(setting('site_favicon')) : asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-icon.png') }}">
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen" data-no-transition>
    <div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">
        {{-- cinematic panel --}}
        <aside class="relative hidden overflow-hidden lg:block" data-hero>
            <img data-hero-bg src="{{ asset('images/hero/hero-night-naked.jpg') }}" alt="" class="absolute inset-0 h-full w-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-ink-950 via-ink-950/50 to-ink-950/20"></div>
            <div class="absolute inset-0 bg-gradient-to-r from-transparent to-ink-950/80"></div>
            <div class="relative flex h-full flex-col justify-between p-12 xl:p-16">
                <a href="{{ url('/') }}" class="text-white">@include('partials.logo')</a>
                <div>
                    <p class="eyebrow mb-6" data-hero-fade>@yield('panel_eyebrow', 'Members only')</p>
                    <h2 class="display-lg">
                        <span class="split-line"><span>@yield('panel_title_1', 'Ride')</span></span>
                        <span class="split-line"><span class="text-outline">@yield('panel_title_2', 'Beyond limits')</span></span>
                    </h2>
                    <p class="mt-6 max-w-md text-sm leading-relaxed text-white/70" data-hero-fade>@yield('panel_text', 'Track orders, manage your garage, book service slots and lock in your next machine — all from one account.')</p>
                </div>
            </div>
        </aside>

        {{-- form --}}
        <section class="relative flex min-h-screen flex-col justify-center overflow-hidden px-6 py-12 sm:px-12">
            <div class="absolute -right-32 -top-32 h-96 w-96 rounded-full bg-brand-500/10 blur-[120px]"></div>
            <a href="{{ url('/') }}" class="relative mb-10 inline-flex items-center gap-2 text-sm text-muted transition hover:text-white lg:hidden">@include('partials.logo')</a>
            <div class="relative mx-auto w-full max-w-md">
                @yield('content')
            </div>
            <p class="relative mt-10 text-center text-xs text-muted"><a href="{{ url('/') }}" class="hover:text-white">← Back to {{ $siteName }}</a></p>
        </section>
    </div>
    <x-toast />
    @include('partials.flash')
    @stack('scripts')
</body>
</html>
