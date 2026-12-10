@extends('layouts.admin')
@section('title', 'Reports')
@section('content')
@php
    $icons = ['sales' => 'wallet', 'bikes' => 'bike', 'service' => 'wrench', 'customers' => 'users', 'inventory' => 'boxes'];
    $kpiIcons = ['wallet', 'shopping-bag', 'trending-up'];
    $q = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
@endphp
<x-admin.page-header title="Reports & analytics" :subtitle="$from->format('d M Y').' - '.$to->format('d M Y')">
    <x-slot:actions>
        <a href="{{ route('admin.reports.export', ['type' => $tab] + $q) }}" class="btn-primary btn-sm" data-no-transition><i data-lucide="download" class="h-4 w-4"></i>Export CSV</a>
    </x-slot:actions>
</x-admin.page-header>

<div class="mb-6 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
    <nav class="flex flex-wrap gap-2" aria-label="Report tabs">
        @foreach ($tabs as $t)
            <a href="{{ route('admin.reports.index', ['tab' => $t] + $q) }}" class="inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-medium transition {{ $tab === $t ? 'border-brand-500 bg-brand-500/15 text-white' : 'border-white/10 text-muted hover:text-white' }}">
                <i data-lucide="{{ $icons[$t] }}" class="h-4 w-4"></i>{{ ucfirst($t) }}
            </a>
        @endforeach
    </nav>
    @if ($tab !== 'inventory')
        <form method="GET" action="{{ route('admin.reports.index') }}" class="flex flex-wrap items-end gap-3">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <div><label class="label" for="from">From</label><input class="field" type="date" id="from" name="from" value="{{ $from->toDateString() }}"></div>
            <div><label class="label" for="to">To</label><input class="field" type="date" id="to" name="to" value="{{ $to->toDateString() }}"></div>
            <button class="btn-dark btn-sm">Apply</button>
        </form>
    @else
        <p class="text-sm text-muted">Inventory is a live snapshot; date range does not apply.</p>
    @endif
</div>

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    @foreach ($report['kpis'] as $label => $value)
        <x-admin.stat-card :label="$label" :value="$value" :icon="$kpiIcons[$loop->index % 3]" />
    @endforeach
</div>

<div class="mb-6 grid gap-6 lg:grid-cols-3">
    @foreach ($report['charts'] as $c)
        @php
            $cfg = ['type' => $c['type'], 'labels' => $c['labels'], 'datasets' => [['label' => $c['title'], 'data' => $c['data']]]];
        @endphp
        <div class="admin-card p-5 {{ ($c['wide'] ?? false) ? 'lg:col-span-2' : '' }}">
            <h2 class="mb-4 font-display text-lg font-semibold">{{ $c['title'] }}</h2>
            @if (count($c['data']) && array_sum($c['data']) > 0)
                <div class="h-72"><canvas data-chart="{{ json_encode($cfg) }}" aria-label="{{ $c['title'] }}"></canvas></div>
            @else
                <p class="flex h-72 items-center justify-center text-sm text-muted">No data for this period.</p>
            @endif
        </div>
    @endforeach
</div>

<div class="grid gap-6 xl:grid-cols-2">
    @foreach ($report['tables'] as $key => $t)
        <div class="{{ $key === 'timeline' || $key === 'parts_value' || $key === 'new' ? 'xl:col-span-2' : '' }}">
            <h2 class="mb-3 font-display text-lg font-semibold">{{ $t['title'] }}</h2>
            <x-admin.table :headers="$t['headers']" :empty="count($t['rows']) === 0" empty-text="No data for this period.">
                @foreach ($t['rows'] as $row)
                    <tr>@foreach ($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                @endforeach
            </x-admin.table>
        </div>
    @endforeach
</div>
@endsection
