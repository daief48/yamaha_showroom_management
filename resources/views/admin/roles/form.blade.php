@extends('layouts.admin')
@php $edit = $role->exists; $isSuper = $role->slug === 'super_admin'; $granted = old('permissions', $granted); @endphp
@section('title', $edit ? 'Edit role' : 'New role')
@section('content')
<x-admin.page-header :title="$edit ? 'Edit '.$role->name : 'New role'">
    <x-slot:actions><a href="{{ route('admin.roles.index') }}" class="btn-ghost btn-sm">Back</a></x-slot:actions>
</x-admin.page-header>
<form method="POST" action="{{ $edit ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="space-y-6">
    @csrf @if ($edit) @method('PUT') @endif
    <x-admin.form-section title="Role" description="System roles can be renamed but not deleted.">
        <x-input name="name" label="Name" :value="$role->name" required />
        <x-input name="description" label="Description" :value="$role->description" />
    </x-admin.form-section>
    <section class="admin-card p-6" x-data="{ all(on, ids) { ids.forEach(i => { const el = document.getElementById('perm-' + i); if (el && !el.disabled) el.checked = on }) } }">
        <h2 class="font-display text-lg font-semibold">Permissions</h2>
        @if ($isSuper)
            <p class="mt-1 text-sm text-muted">The super admin role always holds every permission.</p>
        @endif
        <div class="mt-5 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($groups as $group => $perms)
                <fieldset class="rounded-xl border border-white/8 p-4" @disabled($isSuper)>
                    <legend class="px-2 text-xs font-semibold uppercase tracking-[0.15em] text-muted">{{ $group }}</legend>
                    @unless ($isSuper)
                        <div class="mb-2 flex gap-3 text-xs"><button type="button" class="text-brand-400 hover:underline" @click="all(true, @js($perms->pluck('id')))">All</button><button type="button" class="text-muted hover:underline" @click="all(false, @js($perms->pluck('id')))">None</button></div>
                    @endunless
                    @foreach ($perms as $p)
                        <label class="flex items-center gap-3 py-1.5 text-sm"><input type="checkbox" id="perm-{{ $p->id }}" name="permissions[]" value="{{ $p->id }}" class="h-4 w-4 accent-red-600" @checked($isSuper || in_array($p->id, $granted))>{{ $p->name }}</label>
                    @endforeach
                </fieldset>
            @endforeach
        </div>
        <x-error name="permissions" />
    </section>
    <div class="flex justify-end gap-3"><a href="{{ route('admin.roles.index') }}" class="btn-ghost">Cancel</a><button class="btn-primary">Save role</button></div>
</form>
@endsection
