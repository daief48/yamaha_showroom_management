{{-- Results fragment: also returned alone for AJAX (?partial=1). Expects $bikes,$wished,$compareIds,$filters,$sorts,$chips --}}
<div data-results>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-muted"><span class="font-semibold text-white">{{ $bikes->total() }}</span> {{ Str::plural('bike', $bikes->total()) }} found</p>
        <div class="flex items-center gap-3">
            <label for="sort" class="text-xs font-semibold uppercase tracking-wider text-muted">Sort</label>
            <select id="sort" name="sort" form="bike-filters" class="field !w-auto !py-2 text-sm" data-auto-submit>
                @foreach ($sorts as $k => $label)<option value="{{ $k }}" @selected(($filters['sort'] ?? 'newest') === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
    </div>

    @if (count($chips))
        <div class="mb-6 flex flex-wrap items-center gap-2">
            @foreach ($chips as $c)
                <a href="{{ $c['url'] }}" data-chip class="group inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/5 px-3 py-1.5 text-xs transition hover:border-brand-500">
                    <span class="text-muted">{{ $c['label'] }}:</span> <span class="font-semibold">{{ $c['value'] }}</span>
                    <i data-lucide="x" class="h-3.5 w-3.5 text-muted group-hover:text-brand-400"></i>
                </a>
            @endforeach
            <a href="{{ route('bikes.index') }}" data-chip class="text-xs font-semibold text-brand-400 hover:underline">Clear all</a>
        </div>
    @endif

    @if ($bikes->isEmpty())
        <x-empty-state icon="bike" title="No bikes match your filters" text="Try removing a filter or searching for something else." action-label="Reset filters" :action-url="route('bikes.index')" />
    @else
        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3" data-reveal-group>
            @foreach ($bikes as $bike)
                <x-bike-card :bike="$bike" :wishlisted="in_array($bike->id, $wished)" :compared="in_array($bike->id, $compareIds)" />
            @endforeach
        </div>
        <x-pagination :paginator="$bikes" />
    @endif
</div>
