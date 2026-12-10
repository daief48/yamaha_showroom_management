@extends('layouts.app')
@section('title', 'Checkout')
@php
    $initDistrict = old('district', $default?->district ?? session(\App\Services\CartService::DISTRICT_SESSION_KEY) ?? '');
    $addrData = $addresses->mapWithKeys(fn ($a) => [$a->id => $a->district])->all();
@endphp
@section('content')
<div class="container-x py-10"
     x-data="{
        addressId: '{{ old('address_id', $addresses->isNotEmpty() ? $default->id : '') }}',
        addrs: @js($addrData),
        district: @js($initDistrict),
        rates: @js($rates),
        subtotal: {{ $s['subtotal'] }}, discount: {{ $s['discount'] }},
        method: '{{ old('payment_method', 'cod') }}',
        get dist() { return this.addressId ? (this.addrs[this.addressId] || '') : this.district },
        get delivery() {
            const base = Math.max(0, this.subtotal - this.discount);
            if (this.rates.threshold && base >= this.rates.threshold) return 0;
            return this.dist === 'Dhaka' ? this.rates.dhaka : this.rates.outside;
        },
        get total() { return Math.max(0, this.subtotal - this.discount) + this.delivery },
        fmt(n) { return '৳' + Math.round(n).toLocaleString('en-IN') },
        busy: false
     }">
    <x-breadcrumb :items="['Cart' => route('cart.index'), 'Checkout' => null]" />
    <h1 class="mt-4 font-display text-3xl font-bold uppercase sm:text-4xl">Checkout</h1>

    @foreach ($s['issues'] as $issue)
        <div class="mt-4 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">{{ $issue }}</div>
    @endforeach

    <form method="POST" action="{{ route('checkout.store') }}" class="mt-8 grid gap-8 lg:grid-cols-[1fr_400px]" @submit="busy = true">
        @csrf
        <div class="space-y-8">
            {{-- Delivery address --}}
            <section class="card p-6">
                <h2 class="font-display text-lg font-bold uppercase">1. Delivery address</h2>

                @if ($addresses->isNotEmpty())
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($addresses as $a)
                            <label class="cursor-pointer rounded-xl border p-4 text-sm transition" :class="addressId == '{{ $a->id }}' ? 'border-brand-500 bg-brand-500/10' : 'border-white/10 hover:border-white/25'">
                                <input type="radio" name="address_id" value="{{ $a->id }}" x-model="addressId" class="sr-only">
                                <span class="flex items-center gap-2 font-semibold">{{ $a->label ?: 'Address' }} @if ($a->is_default)<x-badge color="green">Default</x-badge>@endif</span>
                                <span class="mt-1 block text-white/80">{{ $a->name }} · {{ $a->phone }}</span>
                                <span class="block text-muted">{{ $a->full_address }}</span>
                            </label>
                        @endforeach
                        <label class="cursor-pointer rounded-xl border border-dashed p-4 text-sm transition" :class="addressId == '' ? 'border-brand-500 bg-brand-500/10' : 'border-white/15 hover:border-white/30'">
                            <input type="radio" name="address_id" value="" x-model="addressId" class="sr-only">
                            <span class="flex items-center gap-2 font-semibold"><i data-lucide="plus" class="h-4 w-4"></i> Use a new address</span>
                        </label>
                    </div>
                    <x-error name="address_id" />
                @endif

                <fieldset class="mt-5 grid gap-4 sm:grid-cols-2" x-show="addressId == ''" x-cloak :disabled="addressId != ''">
                    <x-input name="name" label="Full name" :value="auth()->user()->name" required />
                    <x-input name="phone" label="Mobile number" type="tel" :value="auth()->user()->phone" placeholder="01712345678" required />
                    <div class="sm:col-span-2"><x-input name="address_line" label="Address" placeholder="House, road, area" required /></div>
                    <x-input name="city" label="City / Thana" required />
                    <div>
                        <x-label for="district" required>District</x-label>
                        <select id="district" name="district" class="field" x-model="district" :disabled="addressId != ''">
                            <option value="">Select district</option>
                            @foreach ($districts as $d)<option @selected(old('district', $initDistrict) === $d)>{{ $d }}</option>@endforeach
                        </select>
                        <x-error name="district" />
                    </div>
                    <x-input name="postcode" label="Postcode" />
                    
                        <label class="flex cursor-pointer items-center gap-3 self-end pb-3 text-sm"><input type="checkbox" name="save_address" value="1" @checked(old('save_address', true)) class="h-4 w-4 rounded border-white/20 bg-ink-800 text-brand-500"> Save this address</label>
                </fieldset>
                <div class="mt-4 max-w-md"><x-input name="email" label="Email for receipt" type="email" :value="auth()->user()->email" /></div>
                <div class="mt-4"><x-textarea name="notes" label="Order notes (optional)" rows="2" /></div>
            </section>

            {{-- Payment --}}
            <section class="card p-6">
                <h2 class="font-display text-lg font-bold uppercase">2. Payment method</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach ($methods as $m)
                        <label class="rounded-xl border p-4 text-sm transition {{ $m['available'] ? 'cursor-pointer' : 'cursor-not-allowed opacity-50' }}" :class="method === '{{ $m['value'] }}' ? 'border-brand-500 bg-brand-500/10' : 'border-white/10 {{ $m['available'] ? 'hover:border-white/25' : '' }}'">
                            <input type="radio" name="payment_method" value="{{ $m['value'] }}" x-model="method" class="sr-only" @disabled(! $m['available'])>
                            <span class="font-semibold">{{ $m['label'] }}</span>
                            <span class="mt-1 block text-xs text-muted">
                                @if (! $m['available']) Not available right now
                                @elseif ($m['value'] === 'cod') Pay in cash when your parcel arrives
                                @else Secure online payment via SSLCommerz @endif
                            </span>
                        </label>
                    @endforeach
                </div>
                <x-error name="payment_method" />
            </section>
        </div>

        {{-- Summary --}}
        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="card p-6">
                <h2 class="font-display text-lg font-bold uppercase">Order summary</h2>
                <ul class="mt-4 max-h-72 space-y-3 overflow-y-auto pr-1">
                    @foreach ($s['lines'] as $line)
                        <li class="flex gap-3 text-sm">
                            <img src="{{ $line['product']->thumbnail_url }}" alt="" class="h-14 w-14 shrink-0 rounded-lg bg-ink-800 object-cover">
                            <div class="min-w-0 flex-1"><p class="line-clamp-2 font-medium">{{ $line['product']->name }}</p><p class="text-xs text-muted">Qty {{ $line['qty'] }}</p></div>
                            <p class="font-semibold">{{ money($line['total']) }}</p>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-5 space-y-2 border-t border-white/10 pt-4 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd>{{ money($s['subtotal']) }}</dd></div>
                    @if ($s['coupon'])<div class="flex justify-between text-green-400"><dt>Coupon {{ $s['coupon']->code }}</dt><dd>− {{ money($s['discount']) }}</dd></div>@endif
                    <div class="flex justify-between"><dt class="text-muted">Delivery</dt><dd x-text="delivery === 0 ? 'Free' : fmt(delivery)"></dd></div>
                    <div class="flex justify-between border-t border-white/10 pt-3 font-display text-xl font-bold"><dt>Total</dt><dd x-text="fmt(total)">{{ money($s['total']) }}</dd></div>
                </dl>
                <p class="mt-2 text-xs text-muted">Final amount is recalculated securely when you place the order.</p>
                <button class="btn-primary btn-lg btn-block mt-5 disabled:opacity-60" :disabled="busy"><span x-show="!busy">Place order</span><span x-show="busy" x-cloak>Placing order…</span></button>
                <a href="{{ route('cart.index') }}" class="mt-3 block text-center text-sm text-muted hover:text-white">← Back to cart</a>
            </div>
        </aside>
    </form>
</div>
@endsection
