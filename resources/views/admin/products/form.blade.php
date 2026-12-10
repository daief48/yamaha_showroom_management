@extends('layouts.admin')
@php $editing = $product->exists; @endphp
@section('title', $editing ? 'Edit part' : 'New part')
@section('content')
@php
    $selected = collect(old('compatible_bikes', $editing ? $product->compatibleBikes->pluck('id')->all() : []))->map(fn ($v) => (int) $v)->all();
    $bikeList = $bikes->map(fn ($b) => ['id' => $b->id, 'label' => trim(($b->brand?->name ?? '').' '.$b->name.($b->model_year ? " ({$b->model_year})" : ''))])->values();
@endphp
<x-admin.page-header :title="$editing ? 'Edit '.$product->name : 'Add a spare part'" subtitle="Part details, pricing, stock, compatibility and photos.">
    <x-slot:actions><a href="{{ route('admin.products.index') }}" class="btn-ghost btn-sm"><i data-lucide="arrow-left" class="h-4 w-4"></i>Back</a></x-slot:actions>
</x-admin.page-header>

<form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}" class="space-y-6">
    @csrf @if ($editing) @method('PUT') @endif

    <x-admin.form-section title="Basic information" description="Name, SKU, category and brand.">
        <div class="col-span-full"><x-input name="name" label="Part name" :value="$product->name" required /></div>
        <x-input name="sku" label="SKU" :value="$product->sku" required hint="Must be unique." />
        <x-select name="product_category_id" label="Category" :value="$product->product_category_id" placeholder="Uncategorized">
            @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((string) old('product_category_id', $product->product_category_id) === (string) $c->id)>{{ $c->parent ? $c->parent->name.' › ' : '' }}{{ $c->name }}</option>@endforeach
        </x-select>
        <x-select name="brand_id" label="Brand" :options="$brands->pluck('name', 'id')" :value="$product->brand_id" placeholder="No brand" />
        <x-input name="weight" label="Weight" :value="$product->weight" hint="e.g. 450 g" />
        <div class="flex flex-wrap items-center gap-6 sm:col-span-2">
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_featured" value="0"><input type="checkbox" name="is_featured" value="1" class="accent-red-600" @checked(old('is_featured', $product->is_featured))> Featured</label>
            <label class="flex items-center gap-2 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="accent-red-600" @checked(old('is_active', $product->is_active ?? true))> Active (visible on site)</label>
        </div>
    </x-admin.form-section>

    <x-admin.form-section title="Pricing & discount" description="Prices in BDT.">
        <x-input name="price" label="Price (৳)" type="number" step="0.01" min="0" :value="$product->price" required />
        <x-input name="discount_price" label="Discount price (৳)" type="number" step="0.01" min="0" :value="$product->discount_price" />
    </x-admin.form-section>

    <x-admin.form-section title="Stock" description="{{ $editing ? 'Changing the stock number records an adjustment in the inventory ledger.' : 'Opening stock and low-stock alert level.' }}">
        <x-input name="stock" label="Units in stock" type="number" min="0" :value="$product->stock ?? 0" required />
        <x-input name="low_stock_threshold" label="Low-stock threshold" type="number" min="0" :value="$product->low_stock_threshold ?? 5" required hint="Alert when stock is at or below this." />
    </x-admin.form-section>

    <x-admin.form-section title="Description">
        <div class="col-span-full"><x-textarea name="description" label="Description" rows="6" :value="$product->description" /></div>
    </x-admin.form-section>

    <x-admin.form-section title="Compatible bikes" description="Which bikes this part fits.">
        <div class="col-span-full" x-data="{ q: '', bikes: @js($bikeList), sel: @js($selected), get shown() { const s = this.q.toLowerCase(); return this.bikes.filter(b => b.label.toLowerCase().includes(s)); } }">
            <input type="search" x-model="q" placeholder="Search bikes…" class="field mb-3">
            <div class="max-h-60 overflow-y-auto rounded-xl border border-white/10 bg-ink-800 p-2">
                <template x-for="b in shown" :key="b.id">
                    <label class="flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-sm hover:bg-white/5"><input type="checkbox" name="compatible_bikes[]" :value="b.id" x-model.number="sel" class="accent-red-600"><span x-text="b.label"></span></label>
                </template>
                <p x-show="!shown.length" class="px-3 py-4 text-sm text-muted">No bikes found.</p>
            </div>
            <p class="mt-2 text-xs text-muted"><span x-text="sel.length"></span> selected</p>
            <x-error name="compatible_bikes" />
        </div>
    </x-admin.form-section>

    <x-admin.form-section title="Images" description="Thumbnail plus a gallery.">
        @include('admin.bikes._gallery', ['model' => $product])
    </x-admin.form-section>

    <div class="sticky bottom-4 z-10 flex justify-end gap-3 rounded-2xl border border-white/10 bg-ink-900/90 p-4 backdrop-blur">
        <a href="{{ route('admin.products.index') }}" class="btn-ghost">Cancel</a>
        <button type="submit" class="btn-primary"><i data-lucide="save" class="h-4 w-4"></i>{{ $editing ? 'Save changes' : 'Create part' }}</button>
    </div>
</form>
@if ($editing)
    @foreach ($product->images as $img)
        <form id="del-img-{{ $img->id }}" method="POST" action="{{ route('admin.products.images.destroy', [$product, $img->id]) }}" class="hidden">@csrf @method('DELETE')</form>
    @endforeach
@endif
@endsection
