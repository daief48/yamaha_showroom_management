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

    <section class="card space-y-5 p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-display text-lg font-semibold">Address book</h2>
                <p class="mt-1 text-sm text-muted">Saved delivery addresses used at checkout.</p>
            </div>
            <a href="{{ route('addresses.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> Add address</a>
        </div>

        @if ($addresses->isEmpty())
            <div class="rounded-card border border-dashed border-white/10 p-8 text-center">
                <i data-lucide="map-pin" class="mx-auto h-8 w-8 text-muted"></i>
                <p class="mt-3 text-sm text-muted">No saved addresses yet. Add one to speed up checkout.</p>
                <a href="{{ route('addresses.create') }}" class="btn-ghost btn-sm mt-4"><i data-lucide="plus" class="h-4 w-4"></i> Add address</a>
            </div>
        @else
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($addresses as $a)
                    <div class="rounded-card border border-white/10 p-5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-display font-semibold">{{ $a->label }}</p>
                            @if ($a->is_default)<x-badge color="green">Default</x-badge>@endif
                        </div>
                        <p class="mt-3 text-sm">{{ $a->name }} · {{ $a->phone }}</p>
                        <p class="mt-1 text-sm text-muted">{{ $a->full_address }}</p>
                        <div class="mt-4 flex flex-wrap items-center gap-2">
                            <a href="{{ route('addresses.edit', $a) }}" class="btn-ghost btn-sm">Edit</a>
                            @unless ($a->is_default)
                                <form method="POST" action="{{ route('addresses.default', $a) }}">@csrf @method('PATCH')<button class="btn-ghost btn-sm">Make default</button></form>
                            @endunless
                            <x-admin.confirm-delete :action="route('addresses.destroy', $a)" title="Delete address?" text="This address will be removed from your account." label="Delete" />
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
@endsection
