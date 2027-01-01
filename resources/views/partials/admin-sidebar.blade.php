@php
    $user = auth()->user();
    $can = fn ($slug) => $user && (! method_exists($user, 'hasPermission') || $user->hasPermission($slug));
    $groups = [];
    foreach (config('admin_nav', []) as $g) {
        $items = [];
        foreach ($g['items'] as $it) {
            $route = collect((array) $it['route'])->first(fn ($r) => Route::has($r));
            if (! $route || ! $can($it['permission'])) { continue; }
            $match = $it['match'] ?? (str_ends_with($route, '.index') ? substr($route, 0, -6).'.*' : $route);
            $it['href'] = route($route);
            $it['active'] = request()->routeIs($match) || request()->routeIs($route);
            $items[] = $it;
        }
        if ($items) { $groups[] = ['group' => $g['group'], 'items' => $items]; }
    }
@endphp
<nav class="flex-1 space-y-7 overflow-y-auto px-3 py-6" aria-label="Admin">
    @forelse ($groups as $g)
        <div>
            <p class="mb-2 px-3 text-[10px] font-semibold uppercase tracking-[0.3em] text-white/30" :class="collapsed && 'lg:hidden'">{{ $g['group'] }}</p>
            <ul class="space-y-0.5">
                @foreach ($g['items'] as $it)
                    @php $count = isset($it['badge']) ? (int) ($navCounts[$it['badge']] ?? 0) : 0; @endphp
                    <li>
                        <a href="{{ $it['href'] }}" title="{{ $it['label'] }}{{ $count ? ' ('.$count.' pending)' : '' }}" @if($it['active']) data-sidebar-active @endif @class([
                            'group relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                            'bg-brand-500/15 text-white' => $it['active'],
                            'text-white/60 hover:bg-white/5 hover:text-white' => ! $it['active'],
                        ]) :class="collapsed && 'lg:justify-center'">
                            @if ($it['active'])<span class="absolute -left-3 top-2 bottom-2 w-1 rounded-r bg-brand-500"></span>@endif
                            <i data-lucide="{{ $it['icon'] }}" @class(['h-[18px] w-[18px] shrink-0', 'text-brand-500' => $it['active']])></i>
                            <span :class="collapsed && 'lg:hidden'" class="truncate">{{ $it['label'] }}</span>
                            @if ($count > 0)
                                {{-- pill when expanded / on mobile --}}
                                <span :class="collapsed && 'lg:hidden'" class="ml-auto flex h-5 min-w-[20px] items-center justify-center rounded-full bg-brand-500 px-1.5 text-[11px] font-bold leading-none text-white">{{ $count > 99 ? '99+' : $count }}</span>
                                {{-- dot when sidebar is collapsed (lg only) --}}
                                <span x-cloak x-show="collapsed" class="absolute right-1.5 top-1.5 hidden h-2 w-2 rounded-full bg-brand-500 lg:block"></span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @empty
        <p class="px-3 text-sm text-muted">No modules available for your role.</p>
    @endforelse
</nav>
