@extends('customer.layout')
@section('title', 'My Addresses')
@section('customer_content')
<div class="mb-6 flex items-center justify-between"><h2 class="font-display text-xl font-semibold">Saved addresses</h2><a href="{{ route('addresses.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> New address</a></div>
@if ($addresses->isEmpty())
    <x-empty-state icon="map-pin" title="No saved addresses" text="Save a delivery address to speed up checkout." action-label="Add address" :action-url="route('addresses.create')" />
@else
    <div class="grid gap-4 md:grid-cols-2">
        @foreach ($addresses as $a)
            <div class="card p-5">
                <div class="flex items-center justify-between"><p class="font-display font-semibold">{{ $a->label }}</p>@if ($a->is_default)<x-badge color="green">Default</x-badge>@endif</div>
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
@endsection
