@props(['class' => ''])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 '.$class]) }}>
    <svg viewBox="0 0 40 40" class="h-8 w-8 shrink-0" fill="none" aria-hidden="true">
        <path d="M3 33 17 5h6l14 28h-8.2L20 14.6 11.4 33H3Z" fill="#e10600"/>
        <path d="M14 27h14l-3 6H11l3-6Z" fill="#fff"/>
    </svg>
    <span class="font-display text-lg font-bold uppercase leading-none tracking-[0.18em]">{{ explode(' ', setting('site_name', 'Apex Motors'))[0] }}<span class="block pt-1 text-[9px] font-medium tracking-[0.5em] text-muted">{{ implode(' ', array_slice(explode(' ', setting('site_name', 'Apex Motors')), 1)) ?: 'Motors' }}</span></span>
</span>
