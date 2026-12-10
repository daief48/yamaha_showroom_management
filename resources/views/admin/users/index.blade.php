@extends('layouts.admin')
@section('title', 'Staff users')
@section('content')
<x-admin.page-header title="Users & roles" subtitle="Staff accounts that can sign in to the admin panel.">
    <x-slot:actions>
        <a href="{{ route('admin.roles.index') }}" class="btn-ghost btn-sm"><i data-lucide="shield" class="h-4 w-4"></i>Manage roles</a>
        <a href="{{ route('admin.users.create') }}" class="btn-primary btn-sm"><i data-lucide="user-plus" class="h-4 w-4"></i>New staff user</a>
    </x-slot:actions>
</x-admin.page-header>
<x-admin.table :headers="['User', 'Role', 'Last login', 'Status', 'Actions|right']" :empty="$users->isEmpty()" empty-text="No staff users match.">
    <x-slot:toolbar>
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input class="field !w-64" type="search" name="q" value="{{ request('q') }}" placeholder="Search name or email">
            <select class="field !w-44" name="role" onchange="this.form.submit()"><option value="">All roles</option>@foreach ($roles as $r)<option value="{{ $r->id }}" @selected(request('role') == $r->id)>{{ $r->name }}</option>@endforeach</select>
            <select class="field !w-40" name="status" onchange="this.form.submit()"><option value="">Any status</option><option value="active" @selected(request('status') === 'active')>Active</option><option value="inactive" @selected(request('status') === 'inactive')>Inactive</option></select>
            <button class="btn-dark btn-sm">Filter</button>
        </form>
    </x-slot:toolbar>
    @foreach ($users as $u)
        <tr>
            <td><p class="font-medium">{{ $u->name }} @if ($u->is(auth()->user()))<span class="text-xs text-muted">(you)</span>@endif</p><p class="text-xs text-muted">{{ $u->email }}</p></td>
            <td><x-badge :color="$u->isSuperAdmin() ? 'red' : 'blue'">{{ $u->role?->name }}</x-badge></td>
            <td class="text-sm text-muted">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
            <td><x-badge :color="$u->is_active ? 'green' : 'gray'">{{ $u->is_active ? 'Active' : 'Inactive' }}</x-badge></td>
            <td><div class="flex justify-end gap-1">
                <a href="{{ route('admin.users.edit', $u) }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                @unless ($u->is(auth()->user()))
                    <form method="POST" action="{{ route('admin.users.toggle', $u) }}">@csrf<button class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="{{ $u->is_active ? 'Deactivate' : 'Activate' }}" title="{{ $u->is_active ? 'Deactivate' : 'Activate' }}"><i data-lucide="{{ $u->is_active ? 'user-x' : 'user-check' }}" class="h-4 w-4"></i></button></form>
                    <x-admin.confirm-delete :action="route('admin.users.destroy', $u)" title="Delete user?" text="This staff account will be removed." icon-only />
                @endunless
            </div></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $users->links() }}</x-slot:footer>
</x-admin.table>
@endsection
