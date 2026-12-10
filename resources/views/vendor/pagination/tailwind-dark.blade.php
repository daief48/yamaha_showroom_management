@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-col items-center gap-4 sm:flex-row sm:justify-between">
        <p class="text-xs text-muted">Showing <span class="font-semibold text-white">{{ $paginator->firstItem() }}</span>–<span class="font-semibold text-white">{{ $paginator->lastItem() }}</span> of <span class="font-semibold text-white">{{ $paginator->total() }}</span></p>
        <ul class="flex flex-wrap items-center justify-center gap-1.5">
            @if ($paginator->onFirstPage())
                <li aria-disabled="true"><span class="flex h-10 w-10 items-center justify-center rounded-full border border-white/8 text-white/20"><i data-lucide="chevron-left" class="h-4 w-4"></i></span></li>
            @else
                <li><a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous" class="flex h-10 w-10 items-center justify-center rounded-full border border-white/10 text-white/80 transition hover:border-brand-500 hover:bg-brand-500"><i data-lucide="chevron-left" class="h-4 w-4"></i></a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li aria-disabled="true"><span class="flex h-10 w-8 items-center justify-center text-muted">…</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li aria-current="page"><span class="flex h-10 min-w-10 items-center justify-center rounded-full bg-brand-500 px-3 text-sm font-bold shadow-[0_8px_24px_-8px_rgba(225,6,0,.8)]">{{ $page }}</span></li>
                        @else
                            <li><a href="{{ $url }}" aria-label="Page {{ $page }}" class="flex h-10 min-w-10 items-center justify-center rounded-full border border-transparent px-3 text-sm text-white/70 transition hover:border-white/15 hover:bg-white/5 hover:text-white">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next" class="flex h-10 w-10 items-center justify-center rounded-full border border-white/10 text-white/80 transition hover:border-brand-500 hover:bg-brand-500"><i data-lucide="chevron-right" class="h-4 w-4"></i></a></li>
            @else
                <li aria-disabled="true"><span class="flex h-10 w-10 items-center justify-center rounded-full border border-white/8 text-white/20"><i data-lucide="chevron-right" class="h-4 w-4"></i></span></li>
            @endif
        </ul>
    </nav>
@endif
