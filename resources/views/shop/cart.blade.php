@extends('layouts.app')
@section('title', 'Your cart')
@section('content')
<div class="container-x py-10">
    <x-breadcrumb :items="['Spare parts' => route('parts.index'), 'Cart' => null]" />
    <h1 class="mt-4 font-display text-3xl font-bold uppercase sm:text-4xl">Shopping cart</h1>

    @foreach ($s['issues'] as $issue)
        <div class="mt-4 flex items-start gap-3 rounded-xl border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200"><i data-lucide="triangle-alert" class="mt-0.5 h-4 w-4 shrink-0"></i>{{ $issue }}</div>
    @endforeach

    @if ($s['lines']->isEmpty())
        <x-empty-state class="mt-8" icon="shopping-bag" title="Your cart is empty" text="Gear up with genuine parts and accessories." action-label="Shop spare parts" :action-url="route('parts.index')" />
    @else
    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_380px]">
        <ul class="space-y-4">
            @foreach ($s['lines'] as $line)
                @php $p = $line['product']; $item = $line['item']; @endphp
                <li x-data="{ removing: false }" x-show="!removing" x-transition:leave="transition duration-300" x-transition:leave-end="opacity-0 -translate-x-6 scale-95" class="card flex gap-4 p-4 {{ $line['unavailable'] ? 'opacity-60' : '' }}">
                    <a href="{{ route('parts.show', $p) }}" class="h-24 w-24 shrink-0 overflow-hidden rounded-xl bg-ink-800"><img src="{{ $p->thumbnail_url }}" alt="{{ $p->name }}" class="h-full w-full object-cover" loading="lazy"></a>
                    <div class="flex min-w-0 flex-1 flex-col">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('parts.show', $p) }}" class="line-clamp-2 font-semibold leading-snug hover:text-brand-400">{{ $p->name }}</a>
                                <p class="mt-1 text-xs text-muted">SKU {{ $p->sku }} · {{ money($line['price']) }} each</p>
                                @if ($line['unavailable'])<p class="mt-1 text-xs font-semibold text-red-400">Out of stock — remove to continue</p>@endif
                            </div>
                            <p class="font-display text-lg font-bold">{{ money($line['total']) }}</p>
                        </div>
                        <div class="mt-auto flex items-center justify-between pt-3">
                            <form method="POST" action="{{ route('cart.update', $item) }}" class="flex items-center rounded-full border border-white/15" x-data>
                                @csrf @method('PATCH')
                                <button name="qty" value="{{ $item->quantity - 1 }}" class="h-9 w-9 transition hover:text-brand-400" aria-label="Decrease quantity">−</button>
                                <span class="w-8 text-center text-sm font-semibold">{{ $item->quantity }}</span>
                                <button name="qty" value="{{ $item->quantity + 1 }}" @disabled($item->quantity >= $p->stock) class="h-9 w-9 transition hover:text-brand-400 disabled:opacity-30" aria-label="Increase quantity">+</button>
                            </form>
                            <form method="POST" action="{{ route('cart.destroy', $item) }}" @submit.prevent="removing = true; setTimeout(() => $el.submit(), 280)">
                                @csrf @method('DELETE')
                                <button class="inline-flex items-center gap-1.5 text-sm text-muted transition hover:text-red-400"><i data-lucide="trash-2" class="h-4 w-4"></i> Remove</button>
                            </form>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>

        <aside class="space-y-5">
            <div class="card p-6">
                <h2 class="font-display text-lg font-bold uppercase">Order summary</h2>

                {{-- Coupon --}}
                <div class="mt-4">
                    @if ($s['coupon'])
                        <div class="flex items-center justify-between rounded-xl border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm">
                            <span><i data-lucide="ticket-percent" class="mr-1 inline h-4 w-4"></i><strong>{{ $s['coupon']->code }}</strong> applied</span>
                            <form method="POST" action="{{ route('cart.coupon.remove') }}">@csrf @method('DELETE')<button class="text-xs text-muted underline hover:text-white">Remove</button></form>
                        </div>
                    @else
                        <form method="POST" action="{{ route('cart.coupon.apply') }}" class="flex gap-2">
                            @csrf
                            <input name="code" value="{{ old('code') }}" placeholder="Coupon code" class="field uppercase" maxlength="50" aria-label="Coupon code" required>
                            <button class="btn-ghost shrink-0">Apply</button>
                        </form>
                        @error('code')<p class="form-error mt-1">{{ $message }}</p>@enderror
                    @endif
                </div>

                {{-- Delivery estimate --}}
                <form method="POST" action="{{ route('cart.delivery') }}" class="mt-4">
                    @csrf
                    <label class="label" for="district">Delivery to</label>
                    <select id="district" name="district" class="field" onchange="this.form.submit()">
                        <option value="">Select district</option>
                        @foreach ($districts as $d)<option @selected($district === $d)>{{ $d }}</option>@endforeach
                    </select>
                    <noscript><button class="btn-ghost btn-sm mt-2">Update</button></noscript>
                </form>

                <dl class="mt-5 space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd>{{ money($s['subtotal']) }}</dd></div>
                    @if ($s['discount'] > 0)<div class="flex justify-between text-green-400"><dt>Discount</dt><dd>− {{ money($s['discount']) }}</dd></div>@endif
                    <div class="flex justify-between"><dt class="text-muted">Delivery ({{ $district ? ($s['delivery']['zone'] === 'dhaka' ? 'Dhaka' : 'Outside Dhaka') : 'Dhaka est.' }})</dt><dd>{{ $s['delivery']['free'] ? 'Free' : money($s['delivery_charge']) }}</dd></div>
                    @if ($s['delivery']['threshold'] && ! $s['delivery']['free'])<p class="text-xs text-muted">Free delivery on orders over {{ money($s['delivery']['threshold']) }}.</p>@endif
                    <div class="flex justify-between border-t border-white/10 pt-3 font-display text-xl font-bold"><dt>Total</dt><dd>{{ money($s['total']) }}</dd></div>
                </dl>

                @if ($s['lines']->contains('unavailable', true))
                    <button class="btn-primary btn-lg btn-block mt-6" disabled>Remove unavailable items</button>
                @else
                    <a href="{{ route('checkout.show') }}" class="btn-primary btn-lg btn-block mt-6">Proceed to checkout <i data-lucide="arrow-right" class="h-4 w-4"></i></a>
                @endif
                @guest<p class="mt-3 text-center text-xs text-muted">You will be asked to sign in at checkout. Your cart is kept.</p>@endguest
            </div>
            <a href="{{ route('parts.index') }}" class="btn-ghost btn-block">Continue shopping</a>
        </aside>
    </div>
    @endif
</div>
@endsection
