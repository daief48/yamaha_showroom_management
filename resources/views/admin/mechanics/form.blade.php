@extends('layouts.admin')
@php $editing = $mechanic->exists; @endphp
@section('title', $editing ? 'Edit mechanic' : 'Add mechanic')
@section('content')
<x-admin.page-header :title="$editing ? 'Edit '.$mechanic->name : 'Add mechanic'"><x-slot:actions><a href="{{ route('admin.mechanics.index') }}" class="btn-dark btn-sm">Back</a></x-slot:actions></x-admin.page-header>
<form method="POST" action="{{ $editing ? route('admin.mechanics.update', $mechanic) : route('admin.mechanics.store') }}" class="space-y-6">
    @csrf @if($editing) @method('PUT') @endif
    <x-admin.form-section title="Profile" description="Contact details and area of expertise.">
        <x-input name="name" label="Name" :value="$mechanic->name" required />
        <x-input name="specialty" label="Specialty" :value="$mechanic->specialty" hint="e.g. Engine, Electrical" />
        <x-input name="phone" label="Phone" :value="$mechanic->phone" />
        <x-input name="email" type="email" label="Email" :value="$mechanic->email" />
        <label class="flex items-center gap-3 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $mechanic->is_active ?? true)) class="h-4 w-4 accent-red-600"> Active (can be assigned)</label>
    </x-admin.form-section>
    <div class="flex gap-3"><button class="btn-primary">{{ $editing ? 'Save changes' : 'Add mechanic' }}</button><a href="{{ route('admin.mechanics.index') }}" class="btn-ghost">Cancel</a></div>
</form>
@endsection
