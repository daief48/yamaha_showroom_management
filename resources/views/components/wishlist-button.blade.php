{{-- <x-wishlist-button type="bike|product" :id="$bike->id" :active="$isWishlisted" /> Posts to /wishlist/toggle {type,id} => {wishlisted:bool,count:int} --}}
@props(['type', 'id', 'active' => false])
<button type="button" data-wishlist data-type="{{ $type }}" data-id="{{ $id }}" aria-pressed="{{ $active ? 'true' : 'false' }}" aria-label="Toggle wishlist"
    {{ $attributes->merge(['class' => 'group/heart flex h-10 w-10 items-center justify-center rounded-full bg-ink-950/60 text-white backdrop-blur transition hover:scale-110 hover:bg-ink-950/80 [&.is-active]:bg-brand-500 '.($active ? 'is-active' : '')]) }}>
    <svg viewBox="0 0 24 24" class="h-[18px] w-[18px] transition group-[.is-active]/heart:fill-white" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8Z"/></svg>
</button>
