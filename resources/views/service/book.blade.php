@extends('layouts.app')
@section('title', 'Book a Service')
@php
    $svcData = $services->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'price' => (float) $s->base_price, 'package' => (bool) $s->is_package, 'category' => $s->category, 'minutes' => $s->duration_minutes])->values();
    $bikeData = $bikes->map(fn ($b) => ['id' => $b->id, 'name' => $b->display_name, 'cc' => $b->engine_cc])->values();
    $init = [
        'service' => (int) $selected ?: null,
        'mode' => old('bike_mode', $bikes->isEmpty() ? 'new' : 'garage'),
        'bike' => (int) old('customer_bike_id') ?: ($bikes->first()?->id),
        'cc' => old('new_bike.engine_cc'),
        'date' => old('scheduled_date', ''),
        'slot' => old('time_slot', ''),
        'parts' => (bool) old('include_parts'),
    ];
@endphp
@section('content')
<section class="py-12"><div class="container-x max-w-6xl">
    <x-breadcrumb :items="['Service' => route('service.index'), 'Book a service' => null]" class="mb-6" />
    <h1 class="display-lg">Book a <span class="text-brand-400">service</span></h1>
    <p class="mt-3 text-white/60">Pick a job, your bike and a time slot. The workshop confirms every request.</p>

    @if ($errors->any())
        <div class="mt-6 rounded-xl border border-red-500/40 bg-red-500/10 p-4 text-sm text-red-200"><p class="font-semibold">Please fix the following:</p><ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('service.book.store') }}" class="mt-10 grid gap-8 lg:grid-cols-[1fr_340px]"
          x-data="serviceBooking(@js($init), @js($svcData), @js($bikeData), @js($bands), @js($closedDays), '{{ $minDate }}', '{{ $maxDate }}', '{{ route('service.slots') }}')" x-init="init()">
        @csrf
        <div class="space-y-6">
            {{-- Step 1 --}}
            <div class="card p-6">
                <h2 class="flex items-center gap-3 font-display text-lg font-semibold"><span class="flex h-7 w-7 items-center justify-center rounded-full bg-brand-500 text-xs">1</span> Choose service</h2>
                <input type="hidden" name="service_id" :value="service">
                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    <template x-for="s in services" :key="s.id">
                        <button type="button" @click="service = s.id" class="rounded-xl border p-4 text-left transition" :class="service === s.id ? 'border-brand-500 bg-brand-500/10' : 'border-white/10 hover:bg-white/5'">
                            <div class="flex items-start justify-between gap-2"><span class="font-medium" x-text="s.name"></span><span x-show="s.package" class="rounded bg-brand-500 px-1.5 py-0.5 text-[10px] font-bold uppercase">Pkg</span></div>
                            <p class="mt-1 text-sm text-brand-400" x-text="fmt(s.price)"></p>
                        </button>
                    </template>
                </div>
                @if ($services->isEmpty())<p class="mt-4 text-sm text-muted">No services are available at the moment.</p>@endif
                <x-error name="service_id" />
            </div>

            {{-- Step 2 --}}
            <div class="card p-6">
                <h2 class="flex items-center gap-3 font-display text-lg font-semibold"><span class="flex h-7 w-7 items-center justify-center rounded-full bg-brand-500 text-xs">2</span> Your bike</h2>
                <input type="hidden" name="bike_mode" :value="mode">
                <div class="mt-4 inline-flex rounded-xl border border-white/10 p-1 text-sm">
                    @if ($bikes->isNotEmpty())<button type="button" @click="mode='garage'" class="rounded-lg px-4 py-2" :class="mode==='garage' && 'bg-brand-500'">From my garage</button>@endif
                    <button type="button" @click="mode='new'" class="rounded-lg px-4 py-2" :class="mode==='new' && 'bg-brand-500'">Add a new bike</button>
                </div>
                <div x-show="mode==='garage'" class="mt-5">
                    <x-label for="customer_bike_id">Select bike</x-label>
                    <select name="customer_bike_id" id="customer_bike_id" x-model.number="bike" class="field mt-1.5" :disabled="mode!=='garage'">
                        @foreach ($bikes as $b)<option value="{{ $b->id }}">{{ $b->display_name }}@if($b->reg_no) - {{ $b->reg_no }}@endif</option>@endforeach
                    </select>
                    <x-error name="customer_bike_id" />
                </div>
                <div x-show="mode==='new'" x-cloak class="mt-5 grid gap-4 sm:grid-cols-2">
                    <x-input name="new_bike[brand]" id="nb_brand" label="Brand" :value="old('new_bike.brand')" ::disabled="mode!=='new'" />
                    <x-input name="new_bike[model]" id="nb_model" label="Model" :value="old('new_bike.model')" ::disabled="mode!=='new'" />
                    <x-input name="new_bike[year]" id="nb_year" type="number" label="Year" :value="old('new_bike.year')" ::disabled="mode!=='new'" />
                    <x-input name="new_bike[engine_cc]" id="nb_cc" type="number" label="Engine (cc)" :value="old('new_bike.engine_cc')" x-model.number="cc" ::disabled="mode!=='new'" />
                    <x-input name="new_bike[reg_no]" id="nb_reg" label="Registration no." :value="old('new_bike.reg_no')" ::disabled="mode!=='new'" />
                    <x-input name="new_bike[color]" id="nb_color" label="Color" :value="old('new_bike.color')" ::disabled="mode!=='new'" />
                    <p class="text-xs text-muted sm:col-span-2">This bike is saved to your garage automatically.</p>
                </div>
            </div>

            {{-- Step 3 --}}
            <div class="card p-6">
                <h2 class="flex items-center gap-3 font-display text-lg font-semibold"><span class="flex h-7 w-7 items-center justify-center rounded-full bg-brand-500 text-xs">3</span> Date &amp; time</h2>
                <div class="mt-5">
                    <x-label for="scheduled_date">Date</x-label>
                    <input type="date" name="scheduled_date" id="scheduled_date" class="field mt-1.5 max-w-xs" x-model="date" @change="loadSlots()" min="{{ $minDate }}" max="{{ $maxDate }}" required>
                    <p class="mt-1.5 text-xs text-muted">Available for the next 30 days. Closed: <span x-text="closedLabel"></span>.</p>
                    <x-error name="scheduled_date" />
                </div>
                <div class="mt-5">
                    <input type="hidden" name="time_slot" :value="slot">
                    <p class="text-sm font-medium">Time slot</p>
                    <p x-show="!date" class="mt-2 text-sm text-muted">Select a date to see available slots.</p>
                    <p x-show="loading" x-cloak class="mt-2 text-sm text-muted">Checking availability...</p>
                    <p x-show="closedDay && !loading" x-cloak class="mt-2 text-sm text-amber-400">The workshop is closed on this date. Please pick another day.</p>
                    <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                        <template x-for="s in slots" :key="s.time">
                            <button type="button" :disabled="!s.available" @click="slot = s.time" class="rounded-xl border px-3 py-3 text-sm transition disabled:cursor-not-allowed disabled:opacity-40"
                                    :class="slot === s.time ? 'border-brand-500 bg-brand-500/15' : 'border-white/10 hover:bg-white/5'">
                                <span class="block font-medium" x-text="s.label"></span>
                                <span class="block text-[11px] text-muted" x-text="s.available ? s.remaining + ' left' : 'Full'"></span>
                            </button>
                        </template>
                    </div>
                    <x-error name="time_slot" />
                </div>
            </div>

            {{-- Step 4 --}}
            <div class="card space-y-5 p-6">
                <h2 class="flex items-center gap-3 font-display text-lg font-semibold"><span class="flex h-7 w-7 items-center justify-center rounded-full bg-brand-500 text-xs">4</span> Extras</h2>
                <label class="flex items-start gap-3 text-sm"><input type="hidden" name="include_parts" value="0"><input type="checkbox" name="include_parts" value="1" x-model="parts" class="mt-0.5 h-4 w-4 accent-brand-500"><span>Include estimated parts &amp; consumables<span class="block text-xs text-muted">Adds a surcharge based on your bike's engine size.</span></span></label>
                <x-textarea name="notes" label="Notes for the workshop" rows="3" :value="old('notes')" />
            </div>
        </div>

        <aside><div class="card sticky top-28 space-y-4 p-6">
            <h2 class="font-display text-lg font-semibold">Estimate <span class="ml-1 rounded bg-white/10 px-1.5 py-0.5 text-[10px] uppercase tracking-wide text-muted">estimate only</span></h2>
            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-muted">Service</dt><dd class="text-right" x-text="current ? current.name : '-'"></dd></div>
                <div class="flex justify-between"><dt class="text-muted">Base price</dt><dd x-text="fmt(base)"></dd></div>
                <div class="flex justify-between" x-show="parts"><dt class="text-muted">Parts surcharge</dt><dd x-text="fmt(surcharge)"></dd></div>
                <div class="flex justify-between"><dt class="text-muted">When</dt><dd class="text-right" x-text="date ? date + (slot ? ' · ' + slot : '') : '-'"></dd></div>
            </dl>
            <div class="flex items-end justify-between border-t border-white/10 pt-4"><span class="text-sm text-muted">Estimated total</span><span class="font-display text-3xl font-bold" x-text="fmt(total)"></span></div>
            <p class="text-xs text-muted">Final cost is confirmed after inspection and shown on your appointment page.</p>
            <button class="btn-primary btn-lg btn-block" :disabled="!service || !date || !slot">Request appointment</button>
        </div></aside>
    </form>
</div></section>
@endsection
@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('serviceBooking', (init, services, bikes, bands, closed, minDate, maxDate, slotsUrl) => ({
        services, bikes, bands, closed, minDate, maxDate,
        service: init.service, mode: init.mode, bike: init.bike, cc: init.cc, date: init.date, slot: init.slot, parts: init.parts,
        slots: [], loading: false, closedDay: false,
        get closedLabel() { const n = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday']; return this.closed.length ? this.closed.map(d => n[d]).join(', ') : 'none'; },
        get current() { return this.services.find(s => s.id === this.service); },
        get base() { return this.current ? this.current.price : 0; },
        get engineCc() { if (this.mode === 'garage') { const b = this.bikes.find(b => b.id === this.bike); return b ? b.cc : null; } return this.cc || null; },
        get surcharge() { if (!this.parts) return 0; const cc = this.engineCc; const bands = this.bands; if (!cc) return bands[0].surcharge; for (const b of bands) { if (b.max === null || cc <= b.max) return b.surcharge; } return 0; },
        get total() { return this.base + this.surcharge; },
        fmt(n) { return '৳' + Math.round(n).toLocaleString('en-IN'); },
        init() { if (this.date) this.loadSlots(true); },
        async loadSlots(keep = false) {
            if (!this.date) return;
            if (!keep) this.slot = '';
            this.loading = true; this.slots = []; this.closedDay = false;
            try {
                const r = await fetch(slotsUrl + '?date=' + encodeURIComponent(this.date), { headers: { Accept: 'application/json' } });
                const d = await r.json();
                this.closed = this.closed; this.slots = d.slots || []; this.closedDay = !!d.closed;
                if (this.slot && !this.slots.find(s => s.time === this.slot && s.available)) this.slot = '';
            } catch (e) { window.toast && window.toast('error', 'Could not load time slots.'); }
            this.loading = false;
        },
    }));
});
</script>
@endpush
