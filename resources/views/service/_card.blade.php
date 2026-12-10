@php $featured = $service->is_package; @endphp
<article class="card card-hover flex h-full flex-col p-6 {{ $featured ? 'border-brand-500/30' : '' }}">
    <div class="flex items-start justify-between gap-3">
        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-500/15 text-brand-400"><i data-lucide="{{ $featured ? 'package-check' : 'wrench' }}" class="h-5 w-5"></i></span>
        @if ($featured)<x-badge color="red">Package</x-badge>@elseif($service->category)<x-badge color="gray">{{ $service->category }}</x-badge>@endif
    </div>
    <h3 class="mt-5 font-display text-xl font-semibold"><a href="{{ route('service.show', $service) }}" class="hover:text-brand-400">{{ $service->name }}</a></h3>
    <p class="mt-2 line-clamp-3 text-sm text-muted">{{ $service->description }}</p>
    @if (! empty($service->includes))
        <ul class="mt-4 space-y-1.5 text-sm text-white/80">
            @foreach (array_slice($service->includes, 0, $featured ? 6 : 3) as $inc)<li class="flex gap-2"><i data-lucide="check" class="mt-0.5 h-4 w-4 shrink-0 text-brand-400"></i>{{ $inc }}</li>@endforeach
        </ul>
    @endif
    <div class="mt-auto flex items-end justify-between pt-6">
        <div><p class="text-[11px] uppercase tracking-wide text-muted">From</p><p class="font-display text-2xl font-bold">{{ money($service->base_price) }}</p><p class="text-xs text-muted">{{ $service->duration_minutes >= 60 ? round($service->duration_minutes / 60, 1).' hr' : $service->duration_minutes.' min' }}</p></div>
        <a href="{{ route('service.book', ['service' => $service->slug]) }}" class="btn-primary btn-sm">Book now</a>
    </div>
</article>
