@extends('layouts.admin')
@section('title', 'Edit bike')
@section('content')
<x-admin.page-header :title="'Edit '.$bike->display_name" :subtitle="'Owner: '.$bike->user?->name"><x-slot:actions><a href="{{ route('admin.garage.show', $bike) }}" class="btn-dark btn-sm">Back</a></x-slot:actions></x-admin.page-header>
<form method="POST" action="{{ route('admin.garage.update', $bike) }}" class="space-y-6">@csrf @method('PUT')
    <x-admin.form-section title="Bike details" description="Correct the details the customer registered.">
        <x-input name="brand" label="Brand" :value="$bike->brand" required /><x-input name="model" label="Model" :value="$bike->model" required />
        <x-input name="year" type="number" label="Year" :value="$bike->year" /><x-input name="reg_no" label="Registration no" :value="$bike->reg_no" />
        <x-input name="color" label="Colour" :value="$bike->color" /><x-input name="odometer" type="number" min="0" label="Odometer (km)" :value="$bike->odometer" />
        <div class="col-span-full"><x-textarea name="notes" label="Notes" :value="$bike->notes" rows="3" /></div>
    </x-admin.form-section>
    <div class="flex gap-3"><button class="btn-primary">Save changes</button><a href="{{ route('admin.garage.show', $bike) }}" class="btn-ghost">Cancel</a></div>
</form>
@endsection
