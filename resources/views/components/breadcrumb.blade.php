{{-- <x-breadcrumb :items="['Bikes' => url('/bikes'), 'Ducati Panigale' => null]" /> last item = current page --}}
@props(['items' => []])
<nav aria-label="Breadcrumb" {{ $attributes->merge(['class' => 'text-xs']) }}>
    <ol class="flex flex-wrap items-center gap-2 text-muted">
        <li><a href="{{ url('/') }}" class="transition hover:text-white">Home</a></li>
        @foreach ($items as $label => $href)
            <li class="text-white/20" aria-hidden="true">/</li>
            <li class="{{ $loop->last ? 'text-white' : '' }}" @if($loop->last) aria-current="page" @endif>
                @if ($href && ! $loop->last)<a href="{{ $href }}" class="transition hover:text-white">{{ $label }}</a>@else{{ $label }}@endif
            </li>
        @endforeach
    </ol>
</nav>
