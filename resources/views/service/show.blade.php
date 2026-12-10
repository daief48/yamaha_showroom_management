@extends('layouts.app')
@section('title', $service->name)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $service->description), 150))
@section('content')
<section class="py-12"><div class="container-x">
    <x-breadcrumb :items="['Service' => route('service.index'), $service->name => null]" class="mb-8" />
    <div class="grid gap-10 lg:grid-cols-[1fr_380px]">
        <div>
            <div class="mb-6 flex flex-wrap gap-2">@if($service->is_package)<x-badge color="red">Package</x-badge>@endif @if($service->category)<x-badge color="gray">{{ $service->category }}</x-badge>@endif</div>
            <h1 class="display-lg">{{ $service->name }}</h1>
            <p class="mt-6 whitespace-pre-line text-lg text-white/70">{{ $service->description }}</p>
            @if (! empty($service->includes))
                <h2 class="mt-10 font-display text-xl font-semibold">What's included</h2>
                <ul class="mt-4 grid gap-3 sm:grid-cols-2">@foreach ($service->includes as $inc)<li class="card flex items-center gap-3 p-4 text-sm"><i data-lucide="check-circle-2" class="h-5 w-5 text-brand-400"></i>{{ $inc }}</li>@endforeach</ul>
            @endif
        </div>
        <aside><div class="card sticky top-28 p-6">
            <p class="text-xs uppercase tracking-wide text-muted">Starting from</p>
            <p class="font-display text-4xl font-bold">{{ money($service->base_price) }}</p>
            <p class="mt-1 text-sm text-muted">Approx. {{ $service->duration_minutes >= 60 ? round($service->duration_minutes / 60, 1).' hours' : $service->duration_minutes.' minutes' }}. Parts, if needed, are quoted separately.</p>
            <a href="{{ route('service.book', ['service' => $service->slug]) }}" class="btn-primary btn-lg btn-block mt-6">Book this service</a>
            <a href="{{ route('service.packages') }}" class="btn-ghost btn-block mt-3">Compare packages</a>
        </div></aside>
    </div>
    @if ($related->isNotEmpty())
        <h2 class="mb-6 mt-20 font-display text-2xl font-bold">You may also need</h2>
        <div class="grid gap-6 md:grid-cols-3">@foreach ($related as $service)@include('service._card')@endforeach</div>
    @endif
</div></section>
@endsection
