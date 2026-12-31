{{-- Video card: shows the thumbnail with a play button; clicking swaps in the YouTube iframe
     (loaded only on click, so nothing autoplays or preloads until the visitor asks for it). --}}
<article x-data="{ playing: false }" class="group overflow-hidden rounded-2xl border border-white/8 bg-ink-900 transition hover:border-white/15">
    <div class="relative aspect-video overflow-hidden bg-ink-950">
        <button type="button" x-show="!playing" @click="playing = true"
                class="absolute inset-0 h-full w-full cursor-pointer" aria-label="Play “{{ $video->title }}”">
            <img src="{{ $video->thumbnail_url }}" alt="{{ $video->title }}" loading="lazy"
                 class="h-full w-full object-cover transition duration-700 group-hover:scale-105">
            <span class="absolute inset-0 bg-gradient-to-t from-ink-950/70 via-ink-950/10 to-transparent"></span>
            <span class="absolute left-1/2 top-1/2 flex h-16 w-16 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-brand-500/90 text-white shadow-[0_10px_30px_-5px_rgba(220,38,38,.6)] transition duration-300 group-hover:scale-110 group-hover:bg-brand-500">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" class="h-7 w-7 translate-x-0.5"><path d="M8 5v14l11-7z"/></svg>
            </span>
        </button>
        <template x-if="playing">
            @if ($video->embed_url)
                <iframe src="{{ $video->embed_url }}" title="{{ $video->title }}"
                        class="absolute inset-0 h-full w-full" loading="lazy"
                        allow="autoplay; encrypted-media; picture-in-picture; fullscreen"
                        referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
            @endif
        </template>
    </div>
    <div class="p-5">
        <h3 class="font-display text-lg font-semibold leading-snug">{{ $video->title }}</h3>
        @if ($video->description)
            <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-muted">{{ $video->description }}</p>
        @endif
    </div>
</article>
