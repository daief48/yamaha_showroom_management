@extends('layouts.admin')
@section('title', 'Audit log')
@section('content')
<x-admin.page-header title="Audit log" subtitle="Who changed what, and when." />
<x-admin.table :headers="['When', 'User', 'Action', 'Subject', 'IP', 'Changes|right']" :empty="$logs->isEmpty()" empty-text="No audit entries match.">
    <x-slot:toolbar>
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div><label class="label" for="user_id">User</label><select class="field !w-44" id="user_id" name="user_id"><option value="">Anyone</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach</select></div>
            <div><label class="label" for="action">Action</label><input class="field !w-40" id="action" name="action" value="{{ request('action') }}" placeholder="e.g. updated"></div>
            <div><label class="label" for="subject">Subject</label><select class="field !w-40" id="subject" name="subject"><option value="">Any</option>@foreach ($subjects as $s)<option value="{{ $s }}" @selected(request('subject') === $s)>{{ class_basename($s) }}</option>@endforeach</select></div>
            <div><label class="label" for="from">From</label><input class="field" type="date" id="from" name="from" value="{{ request('from') }}"></div>
            <div><label class="label" for="to">To</label><input class="field" type="date" id="to" name="to" value="{{ request('to') }}"></div>
            <button class="btn-dark btn-sm">Filter</button>
            <a href="{{ route('admin.audit-logs.index') }}" class="btn-ghost btn-sm">Reset</a>
        </form>
    </x-slot:toolbar>
    @foreach ($logs as $log)
        <tr x-data="{ open: false }">
            <td class="whitespace-nowrap text-sm text-muted">{{ $log->created_at?->format('d M Y H:i') }}</td>
            <td>{{ $log->user?->name ?? 'System' }}</td>
            <td><x-badge color="blue">{{ $log->action }}</x-badge></td>
            <td class="text-sm">{{ $log->subject_type ? class_basename($log->subject_type) : '-' }}@if ($log->subject_id) <span class="text-muted">#{{ $log->subject_id }}</span>@endif</td>
            <td class="text-xs text-muted">{{ $log->ip }}</td>
            <td class="text-right">
                @if ($log->changes)
                    <button type="button" class="text-sm text-brand-400 hover:underline" @click="open = !open" x-text="open ? 'Hide' : 'View diff'">View diff</button>
                    <pre x-show="open" x-cloak class="mt-2 max-w-md overflow-x-auto rounded-lg bg-black/40 p-3 text-left text-xs">{{ json_encode($log->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                @else
                    <span class="text-muted">-</span>
                @endif
            </td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $logs->links() }}</x-slot:footer>
</x-admin.table>
@endsection
