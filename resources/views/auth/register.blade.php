@extends('layouts.auth')
@section('title', 'Create account')

@section('panel_eyebrow', 'Join the pack')
@section('panel_title_1', 'Join')
@section('panel_title_2', 'The pack')
@section('panel_text', 'Create an account to order parts, book services and test rides in a few clicks.')

@section('content')
            <h1 class="font-display text-3xl font-bold text-white">Create your account</h1>
            <p class="mt-2 text-sm text-muted">Order parts, book services and test rides in a few clicks.</p>

            <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5" novalidate>
                @csrf
                @include('auth.partials.field', ['name' => 'name', 'label' => 'Full name', 'autocomplete' => 'name', 'required' => true, 'autofocus' => true, 'placeholder' => 'Rahim Uddin'])
                @include('auth.partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'autocomplete' => 'email', 'required' => true, 'placeholder' => 'you@example.com'])
                @include('auth.partials.field', ['name' => 'phone', 'label' => 'Mobile number (optional)', 'type' => 'tel', 'autocomplete' => 'tel', 'placeholder' => '01712345678'])
                @include('auth.partials.field', ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => true, 'placeholder' => 'At least 8 characters'])
                @include('auth.partials.field', ['name' => 'password_confirmation', 'label' => 'Confirm password', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => true])

                <div>
                    <label class="inline-flex cursor-pointer items-start gap-2 text-sm text-white/70">
                        <input type="checkbox" name="terms" value="1" class="mt-0.5 h-4 w-4 rounded border-white/20 bg-white/5 accent-[#e10600]" @checked(old('terms'))>
                        <span>I agree to the terms of service and privacy policy.</span>
                    </label>
                    @error('terms')<p class="mt-1.5 text-sm text-brand-400" role="alert">{{ $message }}</p>@enderror
                </div>

                <button type="submit" class="btn-primary w-full justify-center">Create account</button>
            </form>

            <p class="mt-8 text-center text-sm text-muted">Already registered?
                <a href="{{ route('login') }}" class="font-medium text-brand-400 transition hover:text-brand-600">Sign in</a>
            </p>
@endsection
