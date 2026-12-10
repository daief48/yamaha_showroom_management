{{-- <x-empty-state icon="package-open" title="Nothing here" text="..." action-label="Browse" action-url="/bikes" /> --}}
@props(['icon' => 'inbox', 'title' => 'Nothing here yet', 'text' => null, 'actionLabel' => null, 'actionUrl' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center rounded-card border border-dashed border-white/12 bg-white/[0.02] px-6 py-16 text-center']) }}>
    <span class="mb-5 flex h-16 w-16 items-center justify-center rounded-full bg-white/5 text-muted"><i data-lucide="{{ $icon }}" class="h-7 w-7"></i></span>
    <h3 class="font-display text-xl font-semibold">{{ $title }}</h3>
    @if ($text)<p class="mt-2 max-w-sm text-sm text-muted">{{ $text }}</p>@endif
    @if ($actionLabel && $actionUrl)<a href="{{ $actionUrl }}" class="btn-primary mt-6">{{ $actionLabel }}</a>@endif
    {{ $slot }}
</div>
