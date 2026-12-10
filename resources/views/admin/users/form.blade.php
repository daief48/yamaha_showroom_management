@extends('layouts.admin')
@php $edit = $user->exists; @endphp
@section('title', $edit ? 'Edit user' : 'New staff user')
@section('content')
<x-admin.page-header :title="$edit ? 'Edit '.$user->name : 'New staff user'">
    <x-slot:actions><a href="{{ route('admin.users.index') }}" class="btn-ghost btn-sm">Back</a></x-slot:actions>
</x-admin.page-header>
<form method="POST" action="{{ $edit ? route('admin.users.update', $user) : route('admin.users.store') }}" class="space-y-6">
    @csrf @if ($edit) @method('PUT') @endif
    <x-admin.form-section title="Account" description="Staff sign in with their email and password.">
        <x-input name="name" label="Full name" :value="$user->name" required />
        <x-input type="email" name="email" label="Email" :value="$user->email" required />
        <x-input name="phone" label="Phone" :value="$user->phone" />
        <div>
            <x-label for="role_id" :required="true">Role</x-label>
            <select name="role_id" id="role_id" class="field" required>
                <option value="">Select role</option>
                @foreach ($roles as $r)<option value="{{ $r->id }}" @selected(old('role_id', $user->role_id) == $r->id)>{{ $r->name }}</option>@endforeach
            </select>
            <x-error name="role_id" />
        </div>
        <label class="flex items-center gap-3 text-sm"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active)) class="h-4 w-4 accent-red-600">Active (can sign in)</label>
    </x-admin.form-section>
    <x-admin.form-section :title="$edit ? 'Change password' : 'Password'" :description="$edit ? 'Leave blank to keep the current password.' : 'At least 8 characters.'">
        <x-input type="password" name="password" label="Password" :required="! $edit" autocomplete="new-password" />
        <x-input type="password" name="password_confirmation" label="Confirm password" :required="! $edit" autocomplete="new-password" />
    </x-admin.form-section>
    <div class="flex justify-end gap-3"><a href="{{ route('admin.users.index') }}" class="btn-ghost">Cancel</a><button class="btn-primary">{{ $edit ? 'Save changes' : 'Create user' }}</button></div>
</form>
@if ($edit && ! $user->is(auth()->user()))
    <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" class="mt-6">
        @csrf
        <x-admin.form-section title="Reset password" description="Set a new password for this user immediately.">
            <x-input type="password" name="password" label="New password" id="reset_password" autocomplete="new-password" />
            <x-input type="password" name="password_confirmation" label="Confirm" id="reset_password_confirmation" autocomplete="new-password" />
            <div class="col-span-full"><button class="btn-dark btn-sm">Reset password</button></div>
        </x-admin.form-section>
    </form>
@endif
@endsection
