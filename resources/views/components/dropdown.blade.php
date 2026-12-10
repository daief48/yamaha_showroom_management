{{-- <x-dropdown align="right|left" width="w-56"><x-slot:trigger><button>Menu</button></x-slot:trigger> links... </x-dropdown> --}}
@props(['align' => 'right', 'width' => 'w-56'])
<div class="relative" x-data="{ open: false }" @click.outside="open=false" @keydown.escape.window="open=false">
    <div @click="open=!open" aria-haspopup="true" :aria-expanded="open">{{ $trigger }}</div>
    <div x-cloak x-show="open" x-transition.origin.top.duration.200ms @click="open=false"
         class="absolute z-50 mt-2 {{ $width }} {{ $align === 'left' ? 'left-0' : 'right-0' }} overflow-hidden rounded-2xl border border-white/10 bg-ink-800 p-2 shadow-2xl">
        {{ $slot }}
    </div>
</div>
