@extends('layouts.auth')
@section('title', 'Sign in')

@section('panel_eyebrow', 'Welcome back')
@section('panel_title_1', 'Ride')
@section('panel_title_2', 'Back on the road')
@section('panel_text', 'Sign in to track orders, manage your garage and book service slots.')

@section('content')
            <h1 class="font-display text-3xl font-bold text-white">Sign in</h1>
            <p class="mt-2 text-sm text-muted">Access your orders, bookings and garage.</p>

            @if (session('status') || session('success'))
                <div class="mt-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') ?? session('success') }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" novalidate>
                @csrf
                @include('auth.partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'autocomplete' => 'username', 'required' => true, 'autofocus' => true, 'placeholder' => 'you@example.com'])
                @include('auth.partials.field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'autocomplete' => 'current-password', 'required' => true, 'placeholder' => '••••••••'])

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-white/70">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 rounded border-white/20 bg-white/5 accent-[#e10600]" @checked(old('remember'))>
                        Remember me
                    </label>
                    <a href="{{ route('password.request') }}" class="text-brand-400 transition hover:text-brand-600">Forgot password?</a>
                </div>

                <button type="submit" class="btn-primary w-full justify-center">Sign in</button>
            </form>

            <p class="mt-8 text-center text-sm text-muted">New to {{ setting('site_name', config('app.name')) }}?
                <a href="{{ route('register') }}" class="font-medium text-brand-400 transition hover:text-brand-600">Create an account</a>
            </p>
@endsection
