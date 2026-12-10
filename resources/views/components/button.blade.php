@props(['variant' => 'primary', 'size' => null, 'href' => null, 'type' => 'button', 'icon' => null, 'block' => false])
@php
    $cls = 'btn-'.$variant.($size ? ' btn-'.$size : '').($block ? ' btn-block' : '');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $cls]) }}>@if($icon)<i data-lucide="{{ $icon }}" class="h-4 w-4"></i>@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $cls]) }}>@if($icon)<i data-lucide="{{ $icon }}" class="h-4 w-4"></i>@endif{{ $slot }}</button>
@endif
