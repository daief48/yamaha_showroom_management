<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') — @yield('heading')</title>
    <meta name="robots" content="noindex">
    <link rel="icon" href="{{ setting('site_favicon') ? asset_url(setting('site_favicon')) : asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-icon.png') }}">
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen" data-no-transition>
<main class="relative isolate flex min-h-screen items-center justify-center overflow-hidden px-6 text-center noise">
    <img src="{{ asset('images/hero/hero-night-naked.jpg') }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover opacity-40">
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink-950 via-ink-950/80 to-ink-950/70"></div>
    <div class="absolute left-1/2 top-1/3 -z-10 h-96 w-96 -translate-x-1/2 rounded-full bg-brand-500/20 blur-[140px]"></div>
    <div class="max-w-2xl">
        <a href="{{ url('/') }}" class="mb-12 inline-block text-white">@include('partials.logo')</a>
        <p class="font-display text-[clamp(7rem,28vw,16rem)] font-bold leading-none tracking-tighter text-outline">@yield('code')</p>
        <h1 class="-mt-4 font-display text-3xl font-bold uppercase tracking-tight sm:text-5xl">@yield('heading')</h1>
        <p class="mx-auto mt-5 max-w-md text-muted">@yield('message')</p>
        <div class="mt-10 flex flex-wrap items-center justify-center gap-4">
            <a href="{{ url('/') }}" class="btn-primary">Back to home</a>
            <a href="{{ url('/bikes') }}" class="btn-ghost">Browse bikes</a>
            @yield('extra')
        </div>
    </div>
</main>
</body>
</html>
