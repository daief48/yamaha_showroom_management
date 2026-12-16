@extends('layouts.auth')
@section('title', 'Admin sign in')

@section('panel_eyebrow', 'Staff portal')
@section('panel_title_1', 'Apex')
@section('panel_title_2', 'Control room')
@section('panel_text', 'Manage inventory, orders, service bookings and the storefront from one secure dashboard.')

@section('content')
            <h1 class="font-display text-3xl font-bold text-white">Admin sign in</h1>
            <p class="mt-2 text-sm text-muted">Staff &amp; management access only.</p>

            @if (session('status') || session('success'))
                <div class="mt-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') ?? session('success') }}</div>
            @endif

            <form method="POST" action="{{ url('/admin/login') }}" class="mt-8 space-y-5" novalidate>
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

                <button type="submit" class="btn-primary w-full justify-center">Sign in to dashboard</button>
            </form>

            <p class="mt-8 text-center text-sm text-muted">Not a staff member?
                <a href="{{ route('login') }}" class="font-medium text-brand-400 transition hover:text-brand-600">Customer sign in</a>
            </p>
@endsection
