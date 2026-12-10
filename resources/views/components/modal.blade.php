{{-- <x-modal name="confirm-x" title="Optional title" max="max-w-lg"> body </x-modal>
     Open: <button @click="$dispatch('open-modal','confirm-x')"> or window.dispatchEvent(new CustomEvent('open-modal',{detail:'confirm-x'})). Close: $dispatch('close-modal','confirm-x') --}}
@props(['name', 'title' => null, 'max' => 'max-w-lg', 'show' => false])
<div x-data="{ open: @js((bool) $show) }" x-cloak x-show="open"
     @open-modal.window="if ($event.detail === '{{ $name }}') open = true"
     @close-modal.window="if ($event.detail === '{{ $name }}') open = false"
     @keydown.escape.window="open = false"
     class="fixed inset-0 z-[90] flex items-center justify-center p-4" role="dialog" aria-modal="true" @if($title) aria-label="{{ $title }}" @endif>
    <div class="absolute inset-0 bg-black/75 backdrop-blur-sm" x-show="open" x-transition.opacity.duration.250ms @click="open=false"></div>
    <div class="relative w-full {{ $max }} overflow-hidden rounded-2xl border border-white/10 bg-ink-800 shadow-2xl" x-show="open"
         x-transition:enter="transition duration-400 ease-[cubic-bezier(.16,1,.3,1)]" x-transition:enter-start="opacity-0 translate-y-6 scale-95" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition duration-200" x-transition:leave-end="opacity-0 scale-95">
        @if ($title)
            <div class="flex items-center justify-between border-b border-white/8 px-6 py-4"><h3 class="font-display text-lg font-semibold">{{ $title }}</h3>
                <button type="button" @click="open=false" class="text-muted transition hover:text-white" aria-label="Close"><i data-lucide="x" class="h-5 w-5"></i></button></div>
        @endif
        <div class="p-6">{{ $slot }}</div>
    </div>
</div>
