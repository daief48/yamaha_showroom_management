@extends('layouts.auth')
@section('title', 'Set new password')

@section('panel_eyebrow', 'New password')
@section('panel_title_1', 'Back in')
@section('panel_title_2', 'The saddle')
@section('panel_text', 'Choose a strong new password for your account.')

@section('content')
            <h1 class="font-display text-3xl font-bold text-white">Set a new password</h1>
            <p class="mt-2 text-sm text-muted">Use at least 8 characters.</p>

            <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                @include('auth.partials.field', ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'value' => $email, 'autocomplete' => 'username', 'required' => true])
                @include('auth.partials.field', ['name' => 'password', 'label' => 'New password', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => true, 'autofocus' => true])
                @include('auth.partials.field', ['name' => 'password_confirmation', 'label' => 'Confirm new password', 'type' => 'password', 'autocomplete' => 'new-password', 'required' => true])
                <button type="submit" class="btn-primary w-full justify-center">Reset password</button>
            </form>
@endsection
