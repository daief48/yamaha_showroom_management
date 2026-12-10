{{-- <x-toast /> — place once per layout. Trigger from JS: window.toast('success'|'error'|'info'|'warning', 'message') --}}
<div x-data aria-live="polite" class="pointer-events-none fixed bottom-5 right-5 z-[100] flex w-[calc(100vw-2.5rem)] max-w-sm flex-col gap-3 sm:bottom-8 sm:right-8">
    <template x-for="t in $store.toasts.items" :key="t.id">
        <div class="toast-enter pointer-events-auto flex items-start gap-3 overflow-hidden rounded-2xl border border-white/10 bg-ink-800/95 p-4 shadow-2xl backdrop-blur-xl" role="status"
             x-transition:leave="transition duration-300" x-transition:leave-end="opacity-0 translate-x-8">
            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full"
                  :class="{'bg-emerald-500/15 text-emerald-400': t.type==='success','bg-red-500/15 text-red-400': t.type==='error','bg-amber-500/15 text-amber-400': t.type==='warning','bg-sky-500/15 text-sky-400': t.type==='info'}">
                <svg x-show="t.type==='success'" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m5 12 5 5 9-10" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <svg x-show="t.type==='error'" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/></svg>
                <svg x-show="t.type==='warning'" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 8v5M12 17h.01" stroke-linecap="round"/></svg>
                <svg x-show="t.type==='info'" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 11v6M12 7h.01" stroke-linecap="round"/></svg>
            </span>
            <p class="flex-1 text-sm leading-snug text-fg" x-text="t.message"></p>
            <button type="button" class="text-muted transition hover:text-white" @click="$store.toasts.dismiss(t.id)" aria-label="Dismiss">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 6l12 12M18 6 6 18" stroke-linecap="round"/></svg>
            </button>
        </div>
    </template>
</div>
