@extends('layouts.admin')
@section('title', 'Edit customer')
@section('content')
<x-admin.page-header :title="'Edit '.$customer->name"><x-slot:actions><a href="{{ route('admin.customers.show', $customer) }}" class="btn-dark btn-sm">Back</a></x-slot:actions></x-admin.page-header>
<form method="POST" action="{{ route('admin.customers.update', $customer) }}" class="space-y-6">@csrf @method('PUT')
    <x-admin.form-section title="Basic info" description="Contact details used for orders and notifications.">
        <x-input name="name" label="Name" :value="$customer->name" required />
        <x-input name="email" type="email" label="Email" :value="$customer->email" required />
        <x-input name="phone" label="Phone" :value="$customer->phone" />
    </x-admin.form-section>
    <div class="flex gap-3"><button class="btn-primary">Save changes</button><a href="{{ route('admin.customers.show', $customer) }}" class="btn-ghost">Cancel</a></div>
</form>
@endsection
