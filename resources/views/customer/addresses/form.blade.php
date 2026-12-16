@extends('customer.layout')
@section('title', $address->exists ? 'Edit address' : 'New address')
@section('customer_content')
<form method="POST" action="{{ $address->exists ? route('addresses.update', $address) : route('addresses.store') }}" class="card space-y-5 p-6">
    @csrf @if ($address->exists) @method('PUT') @endif
    <h2 class="font-display text-lg font-semibold">{{ $address->exists ? 'Edit address' : 'New address' }}</h2>
    <div class="grid gap-5 sm:grid-cols-2">
        <x-input name="label" label="Label" :value="$address->label ?? 'Home'" hint="e.g. Home, Office" required />
        <x-input name="name" label="Recipient name" :value="$address->name ?? auth()->user()->name" required />
        <x-input name="phone" label="Phone" :value="$address->phone ?? auth()->user()->phone" required />
        <x-input name="postcode" label="Postcode" :value="$address->postcode" />
        <div class="sm:col-span-2"><x-input name="address_line" label="Address" :value="$address->address_line" required /></div>
        <x-input name="city" label="City" :value="$address->city ?? 'Dhaka'" required />
        <x-input name="district" label="District" :value="$address->district ?? 'Dhaka'" required />
    </div>
    <label class="flex items-center gap-3 text-sm"><input type="hidden" name="is_default" value="0"><input type="checkbox" name="is_default" value="1" class="h-4 w-4 accent-brand-500" @checked(old('is_default', $address->is_default))> Use as my default address</label>
    <div class="flex gap-3"><button class="btn-primary">Save address</button><a href="{{ route('customer.profile') }}" class="btn-ghost">Cancel</a></div>
</form>
@endsection
