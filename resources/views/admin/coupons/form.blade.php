@extends('layouts.admin')
@php $editing = $coupon->exists; @endphp
@section('title', $editing ? 'Edit coupon' : 'New coupon')
@section('content')
<x-admin.page-header :title="$editing ? 'Edit '.$coupon->code : 'New coupon'"><x-slot:actions><a href="{{ route('admin.coupons.index') }}" class="btn-dark btn-sm">Back</a></x-slot:actions></x-admin.page-header>
<form method="POST" action="{{ $editing ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="space-y-6">
    @csrf @if($editing) @method('PUT') @endif
    <x-admin.form-section title="Code & discount" description="Codes are stored in uppercase.">
        <x-input name="code" label="Code" :value="$coupon->code" required maxlength="40" style="text-transform:uppercase" />
        <x-select name="type" label="Type" :options="['percent' => 'Percentage (%)', 'fixed' => 'Fixed amount (BDT)']" :value="$coupon->type" required />
        <x-input name="value" type="number" step="0.01" min="0" label="Value" :value="$coupon->value" required />
        <x-input name="max_discount" type="number" step="0.01" min="0" label="Max discount (BDT)" :value="$coupon->max_discount" hint="Caps percentage coupons. Optional." />
        <x-input name="min_order" type="number" step="0.01" min="0" label="Minimum order (BDT)" :value="$coupon->min_order" />
    </x-admin.form-section>
    <x-admin.form-section title="Limits & validity" description="Usage so far: {{ $coupon->used_count ?? 0 }}.">
        <x-input name="usage_limit" type="number" min="1" label="Usage limit" :value="$coupon->usage_limit" hint="Leave blank for unlimited." />
        <label class="flex items-center gap-3 self-end pb-3 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active ?? true)) class="h-4 w-4 accent-red-600"> Active</label>
        <x-input name="starts_at" type="datetime-local" label="Starts at" :value="$coupon->starts_at?->format('Y-m-d\TH:i')" />
        <x-input name="expires_at" type="datetime-local" label="Expires at" :value="$coupon->expires_at?->format('Y-m-d\TH:i')" />
    </x-admin.form-section>
    <div class="flex gap-3"><button class="btn-primary">{{ $editing ? 'Save changes' : 'Create coupon' }}</button><a href="{{ route('admin.coupons.index') }}" class="btn-ghost">Cancel</a></div>
</form>
@endsection
