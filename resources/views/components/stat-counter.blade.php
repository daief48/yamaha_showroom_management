{{-- <x-stat-counter :value="2400" suffix="+" label="Bikes sold" /> --}}
@props(['value', 'label', 'prefix' => '', 'suffix' => '', 'decimals' => 0])
<div {{ $attributes->merge(['class' => 'text-center md:text-left']) }}>
    <p class="font-display text-5xl font-bold tracking-tight md:text-6xl" data-counter="{{ $value }}" data-prefix="{{ $prefix }}" data-suffix="{{ $suffix }}" data-decimals="{{ $decimals }}">{{ $prefix }}{{ number_format($value, $decimals) }}{{ $suffix }}</p>
    <p class="mt-2 text-xs font-semibold uppercase tracking-[0.25em] text-muted">{{ $label }}</p>
</div>
