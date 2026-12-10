{{-- <x-pagination :paginator="$bikes" /> — wrapper for $paginator->links() with the dark default view --}}
@props(['paginator'])
@if ($paginator->hasPages())<div {{ $attributes->merge(['class' => 'mt-12']) }}>{{ $paginator->withQueryString()->links() }}</div>@endif
