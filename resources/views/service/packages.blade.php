@extends('layouts.app')
@section('title', 'Service Packages')
@section('main_class', '')
@section('content')
@include('partials.page-hero', ['crumb' => 'Packages', 'eyebrow' => 'Transparent pricing', 'title' => 'Service <span class="text-outline">packages</span>', 'text' => 'Pick the tier that fits your bike. Final cost is confirmed after inspection.', 'image' => 'images/hero/hero-night-naked.jpg'])
<section class="py-14"><div class="container-x">
    <form method="GET" class="mb-10 flex flex-wrap items-center gap-2">
        <a href="{{ route('service.packages') }}" class="rounded-full border px-4 py-2 text-sm transition {{ ! $category ? 'border-brand-500 bg-brand-500' : 'border-white/10 hover:bg-white/5' }}">All</a>
        @foreach ($categories as $c)
            <a href="{{ route('service.packages', ['category' => $c]) }}" class="rounded-full border px-4 py-2 text-sm transition {{ $category === $c ? 'border-brand-500 bg-brand-500' : 'border-white/10 hover:bg-white/5' }}">{{ $c }}</a>
        @endforeach
    </form>

    @if ($packages->isEmpty() && $singles->isEmpty())
        <x-empty-state icon="wrench" title="No services found" text="Try another category." action-label="Show all" :action-url="route('service.packages')" />
    @endif

    @if ($packages->isNotEmpty())
        <h2 class="mb-6 font-display text-2xl font-bold">Packages</h2>
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3" data-reveal-group>@foreach ($packages as $service)@include('service._card')@endforeach</div>

        @if ($packages->count() > 1)
        <h2 class="mb-6 mt-16 font-display text-2xl font-bold">Compare tiers</h2>
        @php $allIncludes = $packages->flatMap(fn ($p) => $p->includes ?? [])->unique()->values(); @endphp
        <div class="overflow-x-auto rounded-card border border-white/10">
            <table class="w-full min-w-[640px] text-sm">
                <thead class="bg-white/5"><tr><th class="p-4 text-left font-medium text-muted">What's included</th>@foreach ($packages as $p)<th class="p-4 text-center"><a href="{{ route('service.show', $p) }}" class="font-display font-semibold hover:text-brand-400">{{ $p->name }}</a><br><span class="text-brand-400">{{ money($p->base_price) }}</span></th>@endforeach</tr></thead>
                <tbody class="divide-y divide-white/10">
                    @foreach ($allIncludes as $inc)
                        <tr><td class="p-4">{{ $inc }}</td>@foreach ($packages as $p)<td class="p-4 text-center">@if (in_array($inc, $p->includes ?? [], true))<i data-lucide="check" class="mx-auto h-4 w-4 text-green-400"></i>@else<span class="text-white/20">-</span>@endif</td>@endforeach</tr>
                    @endforeach
                    <tr><td class="p-4 text-muted">Duration</td>@foreach ($packages as $p)<td class="p-4 text-center">{{ $p->duration_minutes >= 60 ? round($p->duration_minutes / 60, 1).' hr' : $p->duration_minutes.' min' }}</td>@endforeach</tr>
                    <tr><td class="p-4"></td>@foreach ($packages as $p)<td class="p-4 text-center"><a href="{{ route('service.book', ['service' => $p->slug]) }}" class="btn-primary btn-sm">Book</a></td>@endforeach</tr>
                </tbody>
            </table>
        </div>
        @endif
    @endif

    @if ($singles->isNotEmpty())
        <h2 class="mb-6 mt-16 font-display text-2xl font-bold">Individual services</h2>
        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3" data-reveal-group>@foreach ($singles as $service)@include('service._card')@endforeach</div>
    @endif
</div></section>
@endsection
