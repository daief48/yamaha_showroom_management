@extends('layouts.admin')
@section('title', 'Roles')
@section('content')
<x-admin.page-header title="Roles & permissions" subtitle="Control what each role can access.">
    <x-slot:actions>
        <a href="{{ route('admin.users.index') }}" class="btn-ghost btn-sm"><i data-lucide="users" class="h-4 w-4"></i>Staff users</a>
        <a href="{{ route('admin.roles.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i>New role</a>
    </x-slot:actions>
</x-admin.page-header>
<x-admin.table :headers="['Role', 'Description', 'Permissions', 'Users', 'Actions|right']" :empty="$roles->isEmpty()">
    @foreach ($roles as $r)
        <tr>
            <td><p class="font-medium">{{ $r->name }}</p><p class="text-xs text-muted">{{ $r->slug }}@if (in_array($r->slug, $system, true)) · system @endif</p></td>
            <td class="text-sm text-muted">{{ $r->description }}</td>
            <td>{{ $r->slug === 'super_admin' ? 'All' : $r->permissions_count }}</td>
            <td>{{ $r->users_count }}</td>
            <td><div class="flex justify-end gap-1">
                <a href="{{ route('admin.roles.edit', $r) }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                @unless (in_array($r->slug, $system, true))
                    <x-admin.confirm-delete :action="route('admin.roles.destroy', $r)" title="Delete role?" icon-only />
                @endunless
            </div></td>
        </tr>
    @endforeach
</x-admin.table>
@endsection
