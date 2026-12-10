@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex items-center justify-between gap-3">
        @if ($paginator->onFirstPage())<span class="btn-ghost btn-sm pointer-events-none opacity-30">Previous</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-ghost btn-sm">Previous</a>@endif
        @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-ghost btn-sm">Next</a>@else<span class="btn-ghost btn-sm pointer-events-none opacity-30">Next</span>@endif
    </nav>
@endif
