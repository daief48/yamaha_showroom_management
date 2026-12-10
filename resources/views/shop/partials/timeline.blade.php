{{-- @include('shop.partials.timeline', ['order' => $order]) — Pending → Confirmed → Processing → Shipped → Delivered (+ cancelled/refunded) --}}
@php
    use App\Enums\OrderStatus;
    $flow = [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Shipped, OrderStatus::Delivered];
    $histories = $order->histories ?? collect();
    $when = fn (OrderStatus $s) => $histories->where('status', $s)->sortBy('created_at')->first()?->created_at;
    $ended = in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Refunded], true);
    $idx = array_search($order->status, $flow, true);
    if ($idx === false) { // cancelled/refunded: show progress reached before ending
        $idx = -1;
        foreach ($flow as $i => $st) { if ($when($st)) { $idx = $i; } }
    }
@endphp
<ol class="relative space-y-6 border-l border-white/10 pl-8">
    @foreach ($flow as $i => $st)
        @php $done = $i <= $idx; $current = $i === $idx && ! $ended; $t = $when($st); @endphp
        <li class="relative">
            <span class="absolute -left-[41px] flex h-5 w-5 items-center justify-center rounded-full border-2 {{ $done ? 'border-brand-500 bg-brand-500' : 'border-white/20 bg-ink-900' }} {{ $current ? 'ring-4 ring-brand-500/25' : '' }}">
                @if ($done)<svg viewBox="0 0 24 24" class="h-3 w-3 text-white" fill="none" stroke="currentColor" stroke-width="3"><path d="m5 12 5 5L20 7"/></svg>@endif
            </span>
            <p class="font-semibold {{ $done ? '' : 'text-muted' }}">{{ $st->label() }}</p>
            <p class="text-xs text-muted">{{ $t ? $t->format('d M Y, h:i A') : ($done ? '' : 'Pending') }}</p>
            @if ($t && ($note = $histories->where('status', $st)->first()?->note))<p class="mt-0.5 text-xs text-white/60">{{ $note }}</p>@endif
        </li>
    @endforeach
    @if ($ended)
        <li class="relative">
            <span class="absolute -left-[41px] flex h-5 w-5 items-center justify-center rounded-full border-2 border-red-500 bg-red-500 ring-4 ring-red-500/25"><svg viewBox="0 0 24 24" class="h-3 w-3 text-white" fill="none" stroke="currentColor" stroke-width="3"><path d="M6 6l12 12M18 6 6 18"/></svg></span>
            <p class="font-semibold text-red-400">{{ $order->status->label() }}</p>
            <p class="text-xs text-muted">{{ ($when($order->status) ?? $order->updated_at)->format('d M Y, h:i A') }}</p>
            @if ($note = $histories->where('status', $order->status)->first()?->note)<p class="mt-0.5 text-xs text-white/60">{{ $note }}</p>@endif
        </li>
    @endif
</ol>
