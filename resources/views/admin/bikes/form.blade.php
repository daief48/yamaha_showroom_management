@extends('layouts.admin')
@php $editing = $bike->exists; @endphp
@section('title', $editing ? 'Edit bike' : 'New bike')
@section('content')
@php
    $specsOld = old('specs', $bike->specifications->map(fn ($s) => ['group' => $s->group, 'key' => $s->key, 'value' => $s->value])->all());
    $colorsOld = old('colors', $bike->colors ?? []);
    $cond = old('condition', $bike->condition?->value ?? $bike->condition ?? 'new');
@endphp
<x-admin.page-header :title="$editing ? 'Edit '.$bike->name : 'Add a bike'" subtitle="Bike details, pricing, stock, specifications and photos.">
    <x-slot:actions><a href="{{ route('admin.bikes.index') }}" class="btn-ghost btn-sm"><i data-lucide="arrow-left" class="h-4 w-4"></i>Back</a></x-slot:actions>
</x-admin.page-header>

<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.bikes.update', $bike) : route('admin.bikes.store') }}" class="space-y-6" x-data="{ cond: '{{ $cond }}' }">
    @csrf @if ($editing) @method('PUT') @endif

    <x-admin.form-section title="Basic information" description="Name, brand, category and condition.">
        <div class="col-span-full"><x-input name="name" label="Bike name" :value="$bike->name" required /></div>
        <x-select name="brand_id" label="Brand" :options="$brands->pluck('name', 'id')" :value="$bike->brand_id" placeholder="Select brand" required />
        <x-select name="bike_category_id" label="Category" :options="$categories->pluck('name', 'id')" :value="$bike->bike_category_id" placeholder="No category" />
        <x-select name="condition" label="Condition" :options="\App\Enums\BikeCondition::options()" :value="$cond" x-model="cond" required />
        <x-input name="model_year" label="Model year" type="number" :value="$bike->model_year" />
        <x-input name="sku" label="SKU / stock code" :value="$bike->sku" hint="Optional, must be unique." />
        <div class="flex flex-wrap items-center gap-6 pt-6">
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_featured" value="0"><input type="checkbox" name="is_featured" value="1" class="accent-red-600" @checked(old('is_featured', $bike->is_featured))> Featured</label>
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="accent-red-600" @checked(old('is_active', $bike->is_active ?? true))> Active (visible on site)</label>
        </div>
    </x-admin.form-section>

    <x-admin.form-section title="Pricing & discount" description="Prices in BDT. Discount price must be below the regular price.">
        <x-input name="price" label="Price (৳)" type="number" step="0.01" min="0" :value="$bike->price" required />
        <x-input name="discount_price" label="Discount price (৳)" type="number" step="0.01" min="0" :value="$bike->discount_price" />
    </x-admin.form-section>

    <x-admin.form-section title="Stock" description="{{ $editing ? 'Changing the number here records an adjustment in the inventory ledger.' : 'Units currently in the showroom.' }}">
        <x-input name="stock" label="Units in stock" type="number" min="0" :value="$bike->stock ?? 0" required />
    </x-admin.form-section>

    <x-admin.form-section title="Used bike details" description="Only for used bikes." x-show="cond === 'used'" x-cloak>
        <x-input name="used_km" label="Kilometers driven" type="number" min="0" :value="$bike->used_km" />
        <x-input name="owner_count" label="Previous owners" type="number" min="0" :value="$bike->owner_count" />
        <x-input name="reg_year" label="Registration year" type="number" :value="$bike->reg_year" />
    </x-admin.form-section>

    <x-admin.form-section title="Engine & performance" description="Headline specs shown on cards and comparison.">
        <x-input name="engine_cc" label="Engine (cc)" type="number" min="0" :value="$bike->engine_cc" />
        <x-input name="mileage" label="Mileage" :value="$bike->mileage" hint="e.g. 45 km/l" />
        <x-input name="transmission" label="Transmission" :value="$bike->transmission" />
        <x-input name="fuel_type" label="Fuel type" :value="$bike->fuel_type" />
        <x-input name="power" label="Power" :value="$bike->power" hint="e.g. 20 PS @ 8500 rpm" />
        <x-input name="torque" label="Torque" :value="$bike->torque" />
        <x-input name="top_speed" label="Top speed" :value="$bike->top_speed" />
        <x-input name="weight" label="Weight" :value="$bike->weight" />
    </x-admin.form-section>

    <x-admin.form-section title="Colors" description="Type a color and press Enter or comma.">
        <div class="col-span-full" x-data="{ colors: @js(array_values($colorsOld)), input: '', add() { const v = this.input.replace(',', '').trim(); if (v && !this.colors.includes(v)) this.colors.push(v); this.input = ''; } }">
            <div class="flex flex-wrap items-center gap-2 rounded-xl border border-white/10 bg-ink-800 p-2.5">
                <template x-for="(c, i) in colors" :key="c"><span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs"><span x-text="c"></span><input type="hidden" name="colors[]" :value="c"><button type="button" @click="colors.splice(i,1)" aria-label="Remove color"><i data-lucide="x" class="h-3 w-3"></i></button></span></template>
                <input type="text" x-model="input" @keydown.enter.prevent="add()" @keydown.comma.prevent="add()" @blur="add()" placeholder="Add color…" class="min-w-[8rem] flex-1 border-0 bg-transparent px-2 py-1 text-sm focus:outline-none">
            </div>
            <x-error name="colors" /><x-error name="colors.*" />
        </div>
    </x-admin.form-section>

    <x-admin.form-section title="Description" description="Shown on the bike detail page.">
        <div class="col-span-full"><x-textarea name="description" label="Description" rows="6" :value="$bike->description" /></div>
    </x-admin.form-section>

    <x-admin.form-section title="Specifications" description="Detailed spec table, grouped (e.g. Engine, Brakes, Dimensions).">
        <div class="col-span-full space-y-3" x-data="{ rows: @js(array_values($specsOld)) }">
            <template x-for="(r, i) in rows" :key="i">
                <div class="grid gap-2 sm:grid-cols-[1fr_1fr_1.5fr_auto]">
                    <input class="field" type="text" :name="`specs[${i}][group]`" x-model="r.group" placeholder="Group (e.g. Engine)">
                    <input class="field" type="text" :name="`specs[${i}][key]`" x-model="r.key" placeholder="Name" required>
                    <input class="field" type="text" :name="`specs[${i}][value]`" x-model="r.value" placeholder="Value" required>
                    <button type="button" class="btn-dark btn-sm !text-red-400" @click="rows.splice(i,1)" aria-label="Remove row"><i data-lucide="trash-2" class="h-4 w-4"></i></button>
                </div>
            </template>
            <p x-show="!rows.length" class="text-sm text-muted">No specification rows yet.</p>
            <button type="button" class="btn-ghost btn-sm" @click="rows.push({group:'', key:'', value:''}); $nextTick(() => window.refreshIcons && refreshIcons())"><i data-lucide="plus" class="h-4 w-4"></i>Add row</button>
            @foreach ($errors->get('specs.*') as $msgs)<p class="form-error">{{ $msgs[0] }}</p>@endforeach
        </div>
    </x-admin.form-section>

    <x-admin.form-section title="Images" description="Thumbnail plus a gallery. Drag & drop to add; reorder and pick the cover.">
        @include('admin.bikes._gallery', ['model' => $bike])
    </x-admin.form-section>

    <div class="sticky bottom-4 z-10 flex justify-end gap-3 rounded-2xl border border-white/10 bg-ink-900/90 p-4 backdrop-blur">
        <a href="{{ route('admin.bikes.index') }}" class="btn-ghost">Cancel</a>
        <button type="submit" class="btn-primary"><i data-lucide="save" class="h-4 w-4"></i>{{ $editing ? 'Save changes' : 'Create bike' }}</button>
    </div>
</form>

@if ($editing)
    @foreach ($bike->images as $img)
        <form id="del-img-{{ $img->id }}" method="POST" action="{{ route('admin.bikes.images.destroy', [$bike, $img->id]) }}" class="hidden">@csrf @method('DELETE')</form>
    @endforeach
@endif
@endsection
