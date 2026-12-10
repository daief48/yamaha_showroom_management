@extends('layouts.admin')
@section('title', 'Contact messages')
@section('content')
<x-admin.page-header title="Contact messages" :subtitle="$unread.' unread'" />
<x-admin.table :headers="['From', 'Subject', 'Received', 'Status', 'Actions|right']" :empty="$messages->isEmpty()" empty-text="No messages found.">
    <x-slot:toolbar>
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <input class="field !w-64" type="search" name="q" value="{{ request('q') }}" placeholder="Search name, email, subject">
            <select class="field !w-40" name="status" onchange="this.form.submit()">
                <option value="">All</option>
                @foreach (['unread' => 'Unread', 'read' => 'Read', 'handled' => 'Handled'] as $v => $l)<option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>@endforeach
            </select>
            <button class="btn-dark btn-sm">Filter</button>
        </form>
    </x-slot:toolbar>
    @foreach ($messages as $m)
        <tr class="{{ $m->read_at ? '' : 'bg-white/[0.03]' }}">
            <td><p class="{{ $m->read_at ? '' : 'font-semibold' }}">{{ $m->name }}</p><p class="text-xs text-muted">{{ $m->email }}</p></td>
            <td class="max-w-sm"><p class="truncate">{{ $m->subject ?: '(no subject)' }}</p><p class="truncate text-xs text-muted">{{ \Illuminate\Support\Str::limit($m->message, 80) }}</p></td>
            <td class="whitespace-nowrap text-sm text-muted">{{ $m->created_at?->diffForHumans() }}</td>
            <td>@if ($m->handled_at)<x-badge color="green">Handled</x-badge>@elseif ($m->read_at)<x-badge color="gray">Read</x-badge>@else<x-badge color="red">New</x-badge>@endif</td>
            <td><div class="flex justify-end gap-1">
                <a href="{{ route('admin.contact-messages.show', $m) }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="View"><i data-lucide="eye" class="h-4 w-4"></i></a>
                <x-admin.confirm-delete :action="route('admin.contact-messages.destroy', $m)" title="Delete message?" icon-only />
            </div></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $messages->links() }}</x-slot:footer>
</x-admin.table>
@endsection
