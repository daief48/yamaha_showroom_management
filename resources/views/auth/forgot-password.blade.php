@extends('layouts.auth')
@section('title', 'Forgot password')

@section('panel_eyebrow', 'Locked out?')
@section('panel_title_1', 'Reset')
@section('panel_title_2', 'Your password')
@section('panel_text', 'We will email you a secure link to set a new password.')

@section('content')
            <h1 class="font-display text-3xl font-bold text-white">Reset your password</h1>
            <p class="mt-2 text-sm text-muted">Enter the email linked to your account.</p>

            @if (session('status'))
                <div class="mt-6 rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5" novalidate>
                @csrf
                @include('auth.partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'autocomplete' => 'email', 'required' => true, 'autofocus' => true, 'placeholder' => 'you@example.com'])
                <button type="submit" class="btn-primary w-full justify-center">Email reset link</button>
            </form>

            <p class="mt-8 text-center text-sm text-muted">
                <a href="{{ route('login') }}" class="font-medium text-brand-400 transition hover:text-brand-600">&larr; Back to sign in</a>
            </p>
@endsection
