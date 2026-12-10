{{-- <x-section-heading eyebrow="Featured" title="Latest <span class='text-outline'>machines</span>" text="..." :link="url('/bikes')" link-label="View all" align="left|center" /> (title is raw HTML) --}}
@props(['eyebrow' => null, 'title', 'text' => null, 'link' => null, 'linkLabel' => 'View all', 'align' => 'left'])
<div {{ $attributes->merge(['class' => 'mb-12 flex flex-col gap-6 md:flex-row md:items-end md:justify-between '.($align === 'center' ? 'items-center text-center md:flex-col md:items-center md:justify-center' : '')]) }}>
    <div class="max-w-2xl">
        @if ($eyebrow)<p class="eyebrow mb-4 reveal">{{ $eyebrow }}</p>@endif
        <h2 class="display-lg" data-split>{!! $title !!}</h2>
        @if ($text)<p class="mt-5 text-base leading-relaxed text-muted reveal">{{ $text }}</p>@endif
    </div>
    @if ($link)<a href="{{ $link }}" class="group inline-flex shrink-0 items-center gap-2 text-sm font-semibold uppercase tracking-widest text-white reveal">{{ $linkLabel }} <span class="flex h-9 w-9 items-center justify-center rounded-full border border-white/20 transition group-hover:border-brand-500 group-hover:bg-brand-500"><i data-lucide="arrow-right" class="h-4 w-4"></i></span></a>@endif
</div>
