{{-- <x-skeleton class="h-6 w-40" /> single block; <x-skeleton variant="card" /> product-card shape; <x-skeleton variant="rows" :count="5" /> --}}
@props(['variant' => 'block', 'count' => 3])
@if ($variant === 'card')
    <div {{ $attributes->merge(['class' => 'card overflow-hidden']) }}><div class="skeleton aspect-[4/3] rounded-none"></div><div class="space-y-3 p-5"><div class="skeleton h-3 w-1/3"></div><div class="skeleton h-5 w-3/4"></div><div class="skeleton h-4 w-1/2"></div></div></div>
@elseif ($variant === 'rows')
    <div {{ $attributes->merge(['class' => 'space-y-3']) }}>@for ($i = 0; $i < $count; $i++)<div class="skeleton h-12"></div>@endfor</div>
@else
    <div {{ $attributes->merge(['class' => 'skeleton h-4 w-full']) }}></div>
@endif
