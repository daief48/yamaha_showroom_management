@extends('customer.layout')
@section('title', 'Profile')
@section('customer_content')
<div class="space-y-8">
    <form method="POST" action="{{ route('customer.profile.update') }}" enctype="multipart/form-data" class="card space-y-5 p-6">
        @csrf @method('PUT')
        <h2 class="font-display text-lg font-semibold">Personal details</h2>
        <div class="flex items-center gap-4">
            <span class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-full bg-brand-500 font-display font-bold">
                @if ($user->avatar_url)<img src="{{ $user->avatar_url }}" alt="" class="h-full w-full object-cover">@else{{ $user->initials }}@endif
            </span>
            <div class="flex-1"><x-input type="file" name="avatar" label="Profile photo" accept="image/*" hint="JPG, PNG, WEBP or GIF up to 4 MB." /></div>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-input name="name" label="Full name" :value="$user->name" required />
            <x-input name="phone" label="Phone" :value="$user->phone" />
            <div class="sm:col-span-2"><x-input name="email" type="email" label="Email" :value="$user->email" required /></div>
        </div>
        <button class="btn-primary">Save changes</button>
    </form>

    <form method="POST" action="{{ route('customer.profile.password') }}" class="card space-y-5 p-6">
        @csrf @method('PUT')
        <h2 class="font-display text-lg font-semibold">Change password</h2>
        <div class="grid gap-5 sm:grid-cols-2">
            <div class="sm:col-span-2"><x-input type="password" name="current_password" label="Current password" autocomplete="current-password" required /></div>
            <x-input type="password" name="password" label="New password" hint="At least 8 characters." autocomplete="new-password" required />
            <x-input type="password" name="password_confirmation" label="Confirm new password" autocomplete="new-password" required />
        </div>
        <button class="btn-primary">Update password</button>
    </form>
</div>
@endsection
