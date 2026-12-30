{{-- Staff/admin portal login — intentionally a different design from the customer login (layouts.auth). --}}
@php $siteName = setting('site_name', 'Apex Motors'); @endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <meta name="theme-color" content="#0a0a0b">
    <title>Admin sign in — {{ $siteName }}</title>
    <link rel="icon" href="{{ setting('site_favicon') ? asset_url(setting('site_favicon')) : asset('favicon.ico') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo-icon.png') }}">
    <script>document.documentElement.classList.add('js')</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-screen overflow-hidden bg-ink-950 text-fg" data-no-transition>
    {{-- console backdrop: grid + twin red glows (no marketing imagery) --}}
    <div class="pointer-events-none absolute inset-0 bg-grid opacity-[0.35]"></div>
    <div class="pointer-events-none absolute -left-40 -top-40 h-[34rem] w-[34rem] rounded-full bg-brand-500/20 blur-[150px]"></div>
    <div class="pointer-events-none absolute -bottom-48 -right-40 h-[30rem] w-[30rem] rounded-full bg-brand-700/15 blur-[150px]"></div>

    <main class="relative z-10 flex min-h-screen items-center justify-center px-5 py-12">
        <div class="w-full max-w-md">
            {{-- brand + portal badge --}}
            <div class="mb-8 flex items-center justify-between">
                <a href="{{ url('/') }}" class="text-white">@include('partials.logo')</a>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-brand-500/40 bg-brand-500/10 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.2em] text-brand-400">
                    <i data-lucide="shield-check" class="h-3.5 w-3.5"></i> Staff portal
                </span>
            </div>

            {{-- console card --}}
            <div class="relative overflow-hidden rounded-2xl border border-white/10 bg-ink-900/80 p-8 shadow-2xl backdrop-blur-xl">
                <div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-brand-500 to-transparent"></div>

                <div class="mb-7 flex items-center gap-4">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-brand-500/15 text-brand-400 ring-1 ring-brand-500/30">
                        <i data-lucide="lock-keyhole" class="h-6 w-6"></i>
                    </span>
                    <div>
                        <h1 class="font-display text-2xl font-bold leading-tight text-white">Admin sign in</h1>
                        <p class="text-sm text-muted">Authorised personnel only</p>
                    </div>
                </div>

                @if (session('status') || session('success'))
                    <div class="mb-5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') ?? session('success') }}</div>
                @endif
                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-brand-500/30 bg-brand-500/10 px-4 py-3 text-sm text-brand-300">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ url('/admin/login') }}" class="space-y-5" novalidate>
                    @csrf
                    @include('auth.partials.field', ['name' => 'email', 'label' => 'Work email', 'type' => 'email', 'autocomplete' => 'username', 'required' => true, 'autofocus' => true, 'placeholder' => 'you@apex.test'])
                    @include('auth.partials.field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'autocomplete' => 'current-password', 'required' => true, 'placeholder' => '••••••••'])

                    <div class="flex items-center justify-between text-sm">
                        <label class="inline-flex cursor-pointer items-center gap-2 text-white/70">
                            <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-white/20 bg-white/5 accent-[#e10600]" @checked(old('remember'))>
                            Remember me
                        </label>
                        <a href="{{ route('password.request') }}" class="text-brand-400 transition hover:text-brand-600">Forgot password?</a>
                    </div>

                    <button type="submit" class="btn-primary w-full justify-center"><i data-lucide="log-in" class="h-4 w-4"></i> Sign in to dashboard</button>
                </form>

                <div class="mt-6 flex items-center gap-2 rounded-xl border border-white/8 bg-white/5 px-3 py-2.5 text-[11px] leading-snug text-muted">
                    <i data-lucide="activity" class="h-4 w-4 shrink-0 text-brand-400"></i>
                    Access is monitored and every sign-in is recorded in the audit log.
                </div>
            </div>

            {{-- footer links --}}
            <div class="mt-6 flex items-center justify-between text-xs text-muted">
                <a href="{{ url('/') }}" class="transition hover:text-white">← Back to {{ $siteName }}</a>
                <a href="{{ route('login') }}" class="font-medium text-brand-400 transition hover:text-brand-600">Customer sign in →</a>
            </div>
        </div>
    </main>

    <x-toast />
    @include('partials.flash')
    @stack('scripts')
</body>
</html>
