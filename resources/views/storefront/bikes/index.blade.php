@extends('layouts.app')
@section('title', 'Motorcycles')
@section('meta_description', 'Browse new and pre-owned motorcycles at Apex Motors. Filter by brand, category, engine size, price and more.')
@section('main_class', '')
@section('content')
@include('partials.page-hero', ['crumb' => 'Bikes', 'eyebrow' => 'The lineup', 'title' => 'Find your <span class="text-outline">machine</span>', 'text' => 'Superbikes, naked bikes, commuters and certified pre-owned — filter your way to the perfect ride.'])

<section class="py-12" x-data="bikeBrowser()" @keydown.escape.window="drawer=false">
    <div class="container-x">
        <div class="mb-6 flex items-center justify-between gap-4 lg:hidden">
            <button type="button" class="btn-ghost" @click="drawer=true"><i data-lucide="sliders-horizontal" class="h-4 w-4"></i> Filters</button>
            <a href="{{ route('compare.index') }}" class="btn-ghost"><i data-lucide="git-compare" class="h-4 w-4"></i> Compare</a>
        </div>

        <div class="grid gap-10 lg:grid-cols-[18rem_1fr]">
            <div x-cloak x-show="drawer" x-transition.opacity class="fixed inset-0 z-40 bg-black/70 lg:hidden" @click="drawer=false"></div>
            <aside class="fixed inset-y-0 left-0 z-50 w-[85%] max-w-sm -translate-x-full overflow-y-auto bg-ink-900 p-6 transition duration-300 lg:static lg:z-auto lg:w-auto lg:max-w-none lg:translate-x-0 lg:overflow-visible lg:bg-transparent lg:p-0"
                :class="drawer && '!translate-x-0'" aria-label="Filters">
                {{-- desktop: the filter panel is its own scroll area (see data-own-scroll in app.js) --}}
                <form id="bike-filters" method="GET" action="{{ route('bikes.index') }}" @submit.prevent="submit($event)" @change="debounced()" data-own-scroll class="space-y-6 lg:sticky lg:top-28 lg:max-h-[calc(100vh-8.5rem)] lg:overflow-y-auto lg:overscroll-contain lg:p-1 lg:pr-3">
                    <div class="flex items-center justify-between lg:hidden">
                        <h2 class="font-display text-lg font-bold">Filters</h2>
                        <button type="button" @click="drawer=false" class="flex h-9 w-9 items-center justify-center rounded-full bg-white/5" aria-label="Close filters"><i data-lucide="x" class="h-4 w-4"></i></button>
                    </div>
                    <div>
                        <label class="label" for="f-search">Search</label>
                        <input id="f-search" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Name, brand, SKU…" class="field" @input.debounce.500ms="submit()">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label" for="f-brand">Brand</label>
                            <select id="f-brand" name="brand" class="field"><option value="">All</option>@foreach ($brands as $b)<option value="{{ $b->slug }}" @selected(($filters['brand'] ?? '') === $b->slug)>{{ $b->name }}</option>@endforeach</select></div>
                        <div><label class="label" for="f-cat">Category</label>
                            <select id="f-cat" name="category" class="field"><option value="">All</option>@foreach ($categories as $c)<option value="{{ $c->slug }}" @selected(($filters['category'] ?? '') === $c->slug)>{{ $c->name }}</option>@endforeach</select></div>
                    </div>
                    <div>
                        <span class="label">Condition</span>
                        <div class="flex gap-2">
                            @foreach (['' => 'All', 'new' => 'New', 'used' => 'Used'] as $val => $lbl)
                                <label class="flex-1 cursor-pointer"><input type="radio" name="condition" value="{{ $val }}" class="peer sr-only" @checked(($filters['condition'] ?? '') === $val)>
                                    <span class="block rounded-xl border border-white/10 py-2 text-center text-sm transition peer-checked:border-brand-500 peer-checked:bg-brand-500/15">{{ $lbl }}</span></label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <span class="label">Price (৳)</span>
                        <div class="grid grid-cols-2 gap-3">
                            <input type="number" min="0" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="Min" class="field" aria-label="Minimum price">
                            <input type="number" min="0" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="Max" class="field" aria-label="Maximum price">
                        </div>
                    </div>
                    <div>
                        <span class="label">Engine (cc)</span>
                        <div class="grid grid-cols-2 gap-3">
                            <input type="number" min="0" name="min_cc" value="{{ $filters['min_cc'] ?? '' }}" placeholder="Min" class="field" aria-label="Minimum cc">
                            <input type="number" min="0" name="max_cc" value="{{ $filters['max_cc'] ?? '' }}" placeholder="Max" class="field" aria-label="Maximum cc">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="label" for="f-tr">Transmission</label>
                            <select id="f-tr" name="transmission" class="field"><option value="">Any</option>@foreach ($transmissions as $t)<option @selected(($filters['transmission'] ?? '') === $t)>{{ $t }}</option>@endforeach</select></div>
                        <div><label class="label" for="f-fuel">Fuel</label>
                            <select id="f-fuel" name="fuel_type" class="field"><option value="">Any</option>@foreach ($fuelTypes as $t)<option @selected(($filters['fuel_type'] ?? '') === $t)>{{ $t }}</option>@endforeach</select></div>
                        <div><label class="label" for="f-color">Color</label>
                            <select id="f-color" name="color" class="field"><option value="">Any</option>@foreach ($colorOptions as $t)<option @selected(($filters['color'] ?? '') === $t)>{{ $t }}</option>@endforeach</select></div>
                        <div><label class="label" for="f-year">Year</label>
                            <select id="f-year" name="year" class="field"><option value="">Any</option>@foreach ($years as $t)<option @selected((string) ($filters['year'] ?? '') === (string) $t)>{{ $t }}</option>@endforeach</select></div>
                    </div>
                    <div>
                        <label class="label" for="f-av">Availability</label>
                        <select id="f-av" name="availability" class="field"><option value="">All</option><option value="in_stock" @selected(($filters['availability'] ?? '') === 'in_stock')>In stock</option><option value="sold_out" @selected(($filters['availability'] ?? '') === 'sold_out')>Sold out</option></select>
                    </div>
                    <div class="flex gap-3">
                        <button class="btn-primary flex-1" type="submit">Apply</button>
                        <a href="{{ route('bikes.index') }}" class="btn-ghost" @click.prevent="reset()">Reset</a>
                    </div>
                </form>
            </aside>

            <div class="min-w-0">
                <div x-ref="skeleton" x-cloak x-show="loading" class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                    @for ($i = 0; $i < 6; $i++)<x-skeleton variant="card" />@endfor
                </div>
                <div x-ref="results" :class="loading && 'hidden'" class="transition">@include('storefront.bikes._results')</div>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('bikeBrowser', () => ({
        drawer: false, loading: false, timer: null, ctrl: null,
        debounced() { clearTimeout(this.timer); this.timer = setTimeout(() => this.submit(), 350); },
        urlFromForm() {
            const p = new URLSearchParams();
            new FormData(document.getElementById('bike-filters')).forEach((v, k) => { if (v !== '' && v !== null) p.append(k, v); });
            const sort = document.querySelector('select[name=sort][form=bike-filters]');
            if (sort && sort.value && !p.has('sort')) p.append('sort', sort.value);
            return p.toString() ? '{{ route('bikes.index') }}?' + p : '{{ route('bikes.index') }}';
        },
        submit() { this.load(this.urlFromForm()); },
        reset() { document.getElementById('bike-filters').reset(); document.querySelectorAll('#bike-filters input:not([type=radio]), #bike-filters select').forEach(e => e.value = ''); document.querySelector('#bike-filters input[name=condition][value=""]').checked = true; this.load('{{ route('bikes.index') }}'); },
        async load(url, push = true) {
            this.ctrl?.abort(); this.ctrl = new AbortController(); this.loading = true; this.drawer = false;
            try {
                const u = new URL(url, location.origin); u.searchParams.set('partial', '1');
                const r = await fetch(u, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: this.ctrl.signal });
                if (!r.ok) throw new Error('bad');
                this.$refs.results.innerHTML = await r.text();
                if (push) history.pushState({}, '', url);
                window.refreshIcons?.(); window.syncCompareButtons?.();
                this.$refs.results.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } catch (e) { if (e.name !== 'AbortError') { location.href = url; } }
            finally { this.loading = false; }
        },
        init() {
            window.addEventListener('popstate', () => this.load(location.href, false));
            this.$refs.results.addEventListener('click', (e) => {
                const a = e.target.closest('a[data-chip], nav a[href*="page="], .pagination a, [role=navigation] a');
                if (a && a.href && !e.metaKey && !e.ctrlKey && a.closest('[data-results]') && (a.hasAttribute('data-chip') || a.href.includes('page='))) { e.preventDefault(); this.load(a.href); }
            });
            this.$refs.results.addEventListener('change', (e) => { if (e.target.matches('[data-auto-submit]')) this.submit(); });
        },
    }));
});
</script>
@endpush
