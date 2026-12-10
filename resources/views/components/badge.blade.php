{{-- <x-badge color="red|green|amber|blue|gray|white">Text</x-badge> --}}
@props(['color' => 'gray'])
@php
    $map = [
        'red' => 'bg-brand-500/15 text-brand-400 ring-brand-500/30',
        'green' => 'bg-emerald-500/15 text-emerald-400 ring-emerald-500/30',
        'amber' => 'bg-amber-500/15 text-amber-400 ring-amber-500/30',
        'blue' => 'bg-sky-500/15 text-sky-400 ring-sky-500/30',
        'purple' => 'bg-violet-500/15 text-violet-400 ring-violet-500/30',
        'gray' => 'bg-white/8 text-white/70 ring-white/15',
        'white' => 'bg-white text-ink-950 ring-white',
        'solid' => 'bg-brand-500 text-white ring-brand-500',
    ];
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-semibold uppercase tracking-wider ring-1 ring-inset '.($map[$color] ?? $map['gray'])]) }}>{{ $slot }}</span>
