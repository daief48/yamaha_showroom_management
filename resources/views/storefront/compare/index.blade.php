@extends('layouts.app')
@section('title', 'Compare bikes')
@section('main_class', '')
@section('content')
@include('partials.page-hero', ['crumb' => 'Compare', 'eyebrow' => 'Side by side', 'title' => 'Compare <span class="text-outline">bikes</span>', 'text' => 'Put up to '.$max.' bikes head to head. The best value in each row is highlighted.'])
<section class="py-14">
    <div class="container-x">
        @if ($bikes->isEmpty())
            <x-empty-state icon="git-compare" title="Nothing to compare yet" text="Add bikes from the lineup using the Compare button on any bike." action-label="Browse bikes" :action-url="route('bikes.index')" />
        @else
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted">{{ $bikes->count() }} of {{ $max }} bikes selected @if($bikes->count() < 2)— add at least one more to compare.@endif</p>
                <div class="flex gap-3">
                    @if ($bikes->count() < $max)<a href="{{ route('bikes.index') }}" class="btn-ghost btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> Add bike</a>@endif
                    <form method="POST" action="{{ route('compare.clear') }}">@csrf @method('DELETE')<button class="btn-ghost btn-sm" type="submit"><i data-lucide="trash-2" class="h-4 w-4"></i> Clear all</button></form>
                </div>
            </div>
            <div class="overflow-x-auto rounded-card border border-white/10 bg-ink-900">
                <table class="w-full min-w-[640px] text-sm">
                    <thead>
                        <tr>
                            <th class="w-44 p-4 text-left align-bottom text-xs uppercase tracking-wider text-muted">Specification</th>
                            @foreach ($bikes as $b)
                                <th class="p-4 text-left align-top">
                                    <div class="relative">
                                        <form method="POST" action="{{ route('compare.remove', $b) }}" class="absolute right-0 top-0">@csrf @method('DELETE')<button class="flex h-7 w-7 items-center justify-center rounded-full bg-white/10 hover:bg-brand-500" aria-label="Remove {{ $b->name }}"><i data-lucide="x" class="h-3.5 w-3.5"></i></button></form>
                                        <a href="{{ route('bikes.show', $b) }}"><img src="{{ $b->thumbnail_url }}" alt="{{ $b->name }}" class="mb-3 aspect-[4/3] w-full rounded-xl object-cover"></a>
                                        <p class="text-[11px] font-semibold uppercase tracking-widest text-brand-500">{{ $b->brand?->name }}</p>
                                        <a href="{{ route('bikes.show', $b) }}" class="font-display text-base font-bold hover:text-brand-400">{{ $b->name }}</a>
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @php $lastGroup = null; @endphp
                        @foreach ($rows as $row)
                            @if ($row['group'] !== $lastGroup)
                                <tr class="bg-white/[0.04]"><td colspan="{{ $bikes->count() + 1 }}" class="px-4 py-2 text-xs font-semibold uppercase tracking-widest text-brand-400">{{ $row['group'] }}</td></tr>
                                @php $lastGroup = $row['group']; @endphp
                            @endif
                            <tr class="border-t border-white/5">
                                <td class="p-4 text-muted">{{ $row['label'] }}</td>
                                @foreach ($bikes as $b)
                                    @php $isBest = in_array($b->id, $row['best']); $val = $row['values'][$b->id] ?? null; @endphp
                                    <td class="p-4 {{ $isBest ? 'font-semibold text-emerald-400' : '' }}">
                                        @if ($val !== null){{ $val }}@if($isBest) <i data-lucide="check-circle-2" class="ml-1 inline h-4 w-4"></i>@endif @else<span class="text-white/25">—</span>@endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr class="border-t border-white/10">
                            <td class="p-4"></td>
                            @foreach ($bikes as $b)<td class="p-4"><a href="{{ route('bikes.show', $b) }}" class="btn-primary btn-sm">View details</a></td>@endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
@endsection
