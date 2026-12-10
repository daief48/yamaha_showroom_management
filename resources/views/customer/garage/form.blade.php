@extends('customer.layout')
@section('title', $bike->exists ? 'Edit bike' : 'Add a bike')
@section('customer_content')
<form method="POST" action="{{ $bike->exists ? route('garage.update', $bike) : route('garage.store') }}" enctype="multipart/form-data" class="card space-y-5 p-6">
    @csrf @if ($bike->exists) @method('PUT') @endif
    <h2 class="font-display text-lg font-semibold">{{ $bike->exists ? 'Edit bike' : 'Add a bike to your garage' }}</h2>
    <div class="grid gap-5 sm:grid-cols-2">
        <x-input name="brand" label="Brand" :value="$bike->brand" required />
        <x-input name="model" label="Model" :value="$bike->model" required />
        <x-input name="year" type="number" label="Year" :value="$bike->year" min="1980" max="{{ date('Y') + 1 }}" />
        <x-input name="color" label="Color" :value="$bike->color" />
        <x-input name="reg_no" label="Registration no." :value="$bike->reg_no" />
        <x-input name="engine_cc" type="number" label="Engine (cc)" :value="$bike->engine_cc" hint="Used to estimate service parts cost." />
        <x-input name="odometer" type="number" label="Odometer (km)" :value="$bike->odometer" min="0" />
        <x-input name="image" type="file" label="Photo" accept="image/*" />
        <div class="sm:col-span-2"><x-textarea name="notes" label="Notes" :value="$bike->notes" rows="3" /></div>
    </div>
    <div class="flex gap-3"><button class="btn-primary">Save bike</button><a href="{{ $bike->exists ? route('garage.show', $bike) : route('garage.index') }}" class="btn-ghost">Cancel</a></div>
</form>
@endsection
