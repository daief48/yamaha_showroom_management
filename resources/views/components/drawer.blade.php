{{-- <x-drawer name="filters" side="right|left" title="Filters" width="max-w-md"> body </x-drawer>  Open: $dispatch('open-drawer','filters') --}}
@props(['name', 'title' => null, 'side' => 'right', 'width' => 'max-w-md', 'show' => false])
@php $from = $side === 'left' ? '-translate-x-full' : 'translate-x-full'; @endphp
<div x-data="{ open: @js((bool) $show) }" x-cloak x-show="open"
     @open-drawer.window="if ($event.detail === '{{ $name }}') open = true"
     @close-drawer.window="if ($event.detail === '{{ $name }}') open = false"
     @keydown.escape.window="open = false" class="fixed inset-0 z-[85]" role="dialog" aria-modal="true">
    <div class="absolute inset-0 bg-black/70 backdrop-blur-sm" x-show="open" x-transition.opacity.duration.300ms @click="open=false"></div>
    <aside class="absolute inset-y-0 {{ $side === 'left' ? 'left-0 border-r' : 'right-0 border-l' }} flex w-full {{ $width }} flex-col border-white/10 bg-ink-900 shadow-2xl"
           x-show="open" x-transition:enter="transition duration-500 ease-[cubic-bezier(.16,1,.3,1)]" x-transition:enter-start="{{ $from }}" x-transition:enter-end="translate-x-0" x-transition:leave="transition duration-300" x-transition:leave-start="translate-x-0" x-transition:leave-end="{{ $from }}">
        <div class="flex items-center justify-between border-b border-white/8 px-6 py-5"><h3 class="font-display text-lg font-bold uppercase tracking-wide">{{ $title }}</h3>
            <button type="button" @click="open=false" class="flex h-9 w-9 items-center justify-center rounded-full border border-white/10 hover:bg-white/10" aria-label="Close"><i data-lucide="x" class="h-4 w-4"></i></button></div>
        <div class="flex-1 overflow-y-auto p-6">{{ $slot }}</div>
    </aside>
</div>
