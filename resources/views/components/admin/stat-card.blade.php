{{-- <x-admin.stat-card label="Revenue" value="৳1.2M" icon="wallet" :delta="12.5" hint="vs last month" /> delta: number (positive green, negative red) --}}
@props(['label', 'value', 'icon' => 'activity', 'delta' => null, 'hint' => null, 'href' => null])
@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'admin-card group relative block overflow-hidden p-5 transition hover:border-white/20']) }}>
    <div class="pointer-events-none absolute -right-8 -top-8 h-28 w-28 rounded-full bg-brand-500/10 blur-2xl transition group-hover:bg-brand-500/20"></div>
    <div class="flex items-start justify-between">
        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-muted">{{ $label }}</p>
        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-white/5 text-brand-400"><i data-lucide="{{ $icon }}" class="h-[18px] w-[18px]"></i></span>
    </div>
    <p class="mt-4 font-display text-3xl font-bold tracking-tight">{{ $value }}</p>
    @if ($delta !== null || $hint)
        <p class="mt-2 flex items-center gap-1.5 text-xs text-muted">
            @if ($delta !== null)<span class="inline-flex items-center gap-0.5 font-semibold {{ $delta >= 0 ? 'text-emerald-400' : 'text-red-400' }}"><i data-lucide="{{ $delta >= 0 ? 'trending-up' : 'trending-down' }}" class="h-3.5 w-3.5"></i>{{ abs($delta) }}%</span>@endif
            {{ $hint }}
        </p>
    @endif
</{{ $tag }}>
