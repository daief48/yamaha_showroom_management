@php
    $siteName = setting('site_name', 'Apex Motors');
    $pageTitle = trim($__env->yieldContent('title'));
    $metaDesc = trim($__env->yieldContent('meta_description')) ?: setting('site_tagline', 'Premium superbikes, genuine spare parts and expert service. Ride beyond limits with '.$siteName.'.');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0a0a0b">
    <title>{{ $pageTitle ? $pageTitle.' — '.$siteName : $siteName.' — Premium Motorcycles' }}</title>
    <meta name="description" content="{{ $metaDesc }}">
    <meta property="og:title" content="{{ $pageTitle ?: $siteName }}">
    <meta property="og:description" content="{{ $metaDesc }}">
    <meta property="og:image" content="{{ trim($__env->yieldContent('og_image')) ?: asset('images/hero/hero-sunset-ride.jpg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen" x-data="navbar" @keydown.escape.window="mobile=false; search=false; mega=null; $store.cart.open=false">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[200] focus:rounded-lg focus:bg-brand-500 focus:px-4 focus:py-2">Skip to content</a>

    @include('partials.navbar')
    @include('partials.cart-drawer')

    <main id="main" class="@yield('main_class', 'pt-20')">
        @yield('content')
    </main>

    @include('partials.footer')

    @if ($wa = preg_replace('/\D+/', '', (string) setting('whatsapp_number', '')))
        <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode('Hi '.$siteName.', I would like to know more.') }}" target="_blank" rel="noopener"
           class="group fixed bottom-5 right-5 z-40 flex h-14 w-14 items-center justify-center rounded-full bg-[#25D366] text-white shadow-[0_10px_30px_-5px_rgba(37,211,102,.6)] transition hover:scale-110 sm:bottom-8 sm:right-8" aria-label="Chat on WhatsApp">
            <span class="absolute inset-0 animate-ping rounded-full bg-[#25D366]/40 [animation-duration:2.5s] motion-reduce:hidden"></span>
            <svg viewBox="0 0 32 32" class="relative h-7 w-7" fill="currentColor" aria-hidden="true"><path d="M16.04 3C9.4 3 4 8.4 4 15.03c0 2.12.55 4.19 1.6 6.01L4 29l8.12-1.57a12 12 0 0 0 3.92.66h.01C22.66 28.09 28 22.7 28 16.06 28 9.4 22.68 3 16.04 3Zm0 22.03h-.01a10 10 0 0 1-5.1-1.4l-.37-.22-3.77.73.77-3.67-.24-.38A9.96 9.96 0 0 1 6.03 15c0-5.5 4.5-10 10.01-10 5.52 0 9.98 4.5 9.98 10.02 0 5.5-4.47 10.01-9.98 10.01Zm5.5-7.5c-.3-.15-1.78-.88-2.05-.98-.28-.1-.48-.15-.68.15-.2.3-.78.98-.95 1.18-.18.2-.35.22-.65.07-.3-.15-1.27-.47-2.42-1.5a9 9 0 0 1-1.67-2.07c-.17-.3-.02-.46.13-.6.14-.13.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.38-.02-.53-.08-.15-.68-1.65-.93-2.25-.25-.58-.5-.5-.68-.5h-.58c-.2 0-.53.08-.8.38-.28.3-1.05 1.02-1.05 2.5s1.08 2.9 1.23 3.1c.15.2 2.12 3.24 5.13 4.54.72.3 1.28.5 1.72.64.72.23 1.37.2 1.89.12.58-.09 1.78-.73 2.03-1.43.25-.7.25-1.3.18-1.43-.08-.12-.28-.2-.58-.35Z"/></svg>
        </a>
    @endif

    @include('storefront.compare._tray')
    <x-toast />
    @include('partials.flash')
    @stack('scripts')
</body>
</html>
