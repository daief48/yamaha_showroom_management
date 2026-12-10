{{-- <x-rating :value="4.5" :count="12" size="sm|md" /> --}}
@props(['value' => 0, 'count' => null, 'size' => 'sm'])
@php $v = max(0, min(5, (float) $value)); $s = $size === 'md' ? 'h-5 w-5' : 'h-3.5 w-3.5'; @endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5']) }} role="img" aria-label="{{ number_format($v, 1) }} out of 5">
    <span class="inline-flex gap-0.5">
        @for ($i = 1; $i <= 5; $i++)
            @php $fill = max(0, min(1, $v - ($i - 1))) * 100; @endphp
            <span class="relative inline-block {{ $s }}">
                <svg viewBox="0 0 24 24" class="absolute inset-0 {{ $s }} text-white/15" fill="currentColor"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/></svg>
                <span class="absolute inset-0 overflow-hidden" style="width: {{ $fill }}%"><svg viewBox="0 0 24 24" class="{{ $s }} text-amber-400" fill="currentColor"><path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/></svg></span>
            </span>
        @endfor
    </span>
    @if ($count !== null)<span class="text-xs text-muted">({{ $count }})</span>@endif
</span>
