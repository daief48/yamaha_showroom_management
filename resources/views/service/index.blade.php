@extends('layouts.app')
@section('title', 'Service Center')
@section('meta_description', 'Certified motorcycle workshop: periodic service, repairs, detailing and transparent packages. Book your slot online.')
@section('main_class', '')
@section('content')
@include('partials.page-hero', ['crumb' => 'Service', 'eyebrow' => 'Apex Service Center', 'title' => 'Precision care for <span class="text-outline">every ride</span>', 'text' => 'Factory-trained mechanics, genuine parts and live progress tracking from drop-off to delivery.', 'image' => 'images/hero/hero-night-naked.jpg'])

<section class="py-16">
    <div class="container-x grid items-center gap-10 lg:grid-cols-2">
        <div class="reveal">
            <p class="eyebrow">Our workshop</p>
            <h2 class="display-lg mt-4">Built by riders, <span class="text-brand-400">for riders</span></h2>
            <p class="mt-5 text-white/70">Every Apex mechanic is trained on the machines we sell. We diagnose first, quote before we touch a bolt, and update you at every stage - so your bike comes back exactly how you want it.</p>
            <div class="mt-8 flex flex-wrap gap-3"><a href="{{ route('service.book') }}" class="btn-primary btn-lg">Book a service</a><a href="{{ route('service.packages') }}" class="btn-ghost btn-lg">View packages</a></div>
        </div>
        <div class="grid grid-cols-2 gap-4" data-reveal-group>
            @foreach ([['shield-check', 'Genuine parts', 'OEM-grade parts only'], ['clock', 'On-time delivery', 'Slots you can rely on'], ['activity', 'Live tracking', 'Follow every stage online'], ['badge-dollar-sign', 'Upfront pricing', 'Estimates before work']] as [$i, $t, $d])
                <div class="card p-5"><i data-lucide="{{ $i }}" class="h-6 w-6 text-brand-400"></i><p class="mt-4 font-display font-semibold">{{ $t }}</p><p class="mt-1 text-xs text-muted">{{ $d }}</p></div>
            @endforeach
        </div>
    </div>
</section>

@if ($categories->isNotEmpty())
<section class="py-12"><div class="container-x">
    <x-section-heading eyebrow="What we do" title="Service <span class='text-brand-400'>categories</span>" />
    <div class="mt-10 grid grid-cols-2 gap-4 md:grid-cols-4" data-reveal-group>
        @foreach ($categories as $c)
            <a href="{{ route('service.packages', ['category' => $c->name]) }}" class="card card-hover p-6 text-center"><i data-lucide="{{ $c->icon ?: 'wrench' }}" class="mx-auto h-7 w-7 text-brand-400"></i><p class="mt-4 font-display font-semibold">{{ $c->name }}</p><p class="text-xs text-muted">{{ $c->services_count }} {{ Str::plural('service', $c->services_count) }}</p></a>
        @endforeach
    </div>
</div></section>
@endif

<section class="py-16"><div class="container-x">
    <x-section-heading eyebrow="How it works" title="Four steps to a <span class='text-brand-400'>healthy bike</span>" />
    <div class="mt-10 grid gap-5 md:grid-cols-4" data-reveal-group>
        @foreach ([['Choose', 'Pick a service or package.'], ['Schedule', 'Select a date and time slot.'], ['Drop off', 'We inspect and start work once confirmed.'], ['Track & ride', 'Follow progress online, then collect your bike.']] as $n => [$t, $d])
            <div class="card relative p-6"><span class="font-display text-5xl font-bold text-white/10">0{{ $n + 1 }}</span><p class="mt-2 font-display text-lg font-semibold">{{ $t }}</p><p class="mt-1 text-sm text-muted">{{ $d }}</p></div>
        @endforeach
    </div>
</div></section>

@if ($packages->isNotEmpty())
<section class="py-16"><div class="container-x">
    <x-section-heading eyebrow="Packages" title="Popular <span class='text-brand-400'>service packages</span>" link="{{ route('service.packages') }}" link-label="Compare all" />
    <div class="mt-10 grid gap-6 md:grid-cols-3" data-reveal-group>@foreach ($packages as $service)@include('service._card')@endforeach</div>
</div></section>
@endif

@if ($services->isNotEmpty())
<section class="py-16"><div class="container-x">
    <x-section-heading eyebrow="Individual jobs" title="Services <span class='text-brand-400'>a la carte</span>" />
    <div class="mt-10 grid gap-6 md:grid-cols-2 lg:grid-cols-3" data-reveal-group>@foreach ($services as $service)@include('service._card')@endforeach</div>
</div></section>
@endif

<section class="py-20"><div class="container-x"><div class="glass relative overflow-hidden rounded-card p-10 text-center md:p-16">
    <div class="absolute -right-20 -top-20 h-64 w-64 rounded-full bg-brand-500/25 blur-[100px]"></div>
    <h2 class="display-lg relative">Ready to book your slot?</h2>
    <p class="relative mx-auto mt-4 max-w-xl text-white/70">It takes under a minute. Pick your bike, choose a time that suits you and we'll take it from there.</p>
    <a href="{{ route('service.book') }}" class="btn-primary btn-lg relative mt-8">Book a service</a>
</div></div></section>
@endsection
