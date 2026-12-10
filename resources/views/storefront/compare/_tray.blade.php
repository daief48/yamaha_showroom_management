{{-- Floating compare tray. Include once per page. Buttons: <button data-compare data-slug data-id data-name data-image> --}}
<div x-data="compareTray()" x-cloak x-show="items.length" x-transition.opacity
     class="fixed inset-x-0 bottom-4 z-40 mx-auto w-[calc(100%-2rem)] max-w-3xl">
    <div class="glass-strong flex items-center gap-4 rounded-2xl border border-white/10 p-3 shadow-2xl">
        <div class="flex flex-1 items-center gap-2 overflow-x-auto">
            <template x-for="it in items" :key="it.id">
                <div class="relative h-12 w-16 shrink-0 overflow-hidden rounded-lg bg-ink-800">
                    <img :src="it.image" :alt="it.name" class="h-full w-full object-cover">
                    <button type="button" @click="remove(it)" class="absolute right-0.5 top-0.5 flex h-4 w-4 items-center justify-center rounded-full bg-black/70 text-[10px]" :aria-label="'Remove ' + it.name">&times;</button>
                </div>
            </template>
            <span class="whitespace-nowrap text-xs text-muted" x-text="items.length + '/{{ \App\Services\CompareService::MAX }} selected'"></span>
        </div>
        <button type="button" @click="clear()" class="text-xs text-muted hover:text-white">Clear</button>
        <a href="{{ route('compare.index') }}" class="btn-primary btn-sm whitespace-nowrap" :class="items.length < 2 && 'pointer-events-none opacity-50'">Compare <span x-text="'(' + items.length + ')'"></span></a>
    </div>
</div>
@once
@push('scripts')
<script>
(function () {
    const base = '{{ url('/compare') }}';
    const hdr = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' };
    window.__compareItems = [];
    window.syncCompareButtons = function () {
        const ids = window.__compareItems.map(i => i.id);
        document.querySelectorAll('[data-compare]').forEach(b => {
            const on = ids.includes(Number(b.dataset.id));
            b.classList.toggle('is-active', on);
            const l = b.querySelector('[data-compare-label]'); if (l) l.textContent = on ? 'Added' : 'Compare';
            b.setAttribute('aria-pressed', on);
        });
    };
    async function call(method, path) {
        const r = await fetch(base + path, { method, headers: hdr, credentials: 'same-origin' });
        const d = await r.json().catch(() => ({}));
        if (!r.ok && d.message) window.toast?.('error', d.message);
        return d;
    }
    function apply(d) { if (d.items) { window.__compareItems = d.items; window.dispatchEvent(new CustomEvent('compare:update', { detail: d.items })); window.syncCompareButtons(); } }
    document.addEventListener('click', async (e) => {
        const b = e.target.closest('[data-compare]'); if (!b) return;
        e.preventDefault();
        const on = window.__compareItems.some(i => i.id === Number(b.dataset.id));
        const d = await call(on ? 'DELETE' : 'POST', '/' + b.dataset.slug);
        apply(d); if (d.ok) window.toast?.(on ? 'info' : 'success', d.message);
    });
    document.addEventListener('alpine:init', () => {
        Alpine.data('compareTray', () => ({
            items: [],
            async init() { apply(await call('GET', '/state')); window.addEventListener('compare:update', e => this.items = e.detail); this.items = window.__compareItems; },
            async remove(it) { apply(await call('DELETE', '/' + it.slug)); },
            async clear() { apply(await call('DELETE', '')); },
        }));
    });
})();
</script>
@endpush
@endonce
