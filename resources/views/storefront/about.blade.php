@extends('layouts.app')
@section('title', 'About Us')
@section('meta_description', 'The story behind '.setting('site_name', 'Apex Motors').' — a rider-owned showroom, workshop and parts store.')
@section('main_class', '')
@section('content')
    @include('partials.page-hero', ['crumb' => 'About', 'eyebrow' => 'Our story', 'title' => 'Built by riders, <span class="text-outline">for riders</span>', 'text' => 'We started with a single garage and a belief: buying a motorcycle should feel as thrilling as riding one.', 'image' => 'images/hero/hero-desert-cruiser.jpg'])

    <section class="py-24">
        <div class="container-x grid items-center gap-16 lg:grid-cols-2">
            <div>
                <p class="eyebrow mb-5 reveal">Who we are</p>
                <h2 class="display-lg" data-split>More than a showroom</h2>
                <div class="prose-dark mt-8 space-y-4 reveal">
                    <p>{{ setting('site_name', 'Apex Motors') }} is a one-stop destination for superbikes, genuine spare parts and expert servicing. Every machine on our floor is hand-picked, inspected and backed by transparent pricing.</p>
                    <p>Our workshop is staffed by factory-trained mechanics who treat every bike as if it were their own. From your first test ride to your hundredth service, we are with you for the whole journey.</p>
                </div>
                <div class="mt-10 grid grid-cols-3 gap-6 border-t border-white/10 pt-10">
                    <x-stat-counter :value="max(1, now()->year - (int) setting('established_year', 2008))" label="Years" />
                    <x-stat-counter :value="2400" suffix="+" label="Bikes sold" />
                    <x-stat-counter :value="5200" suffix="+" label="Services" />
                </div>
            </div>
            <div class="reveal-img relative aspect-[4/5] overflow-hidden rounded-card"><img src="{{ asset('images/bikes/ktm-rc-white.jpg') }}" alt="Sport bike on display" class="h-full w-full object-cover" loading="lazy"></div>
        </div>
    </section>

    <section class="py-24">
        <div class="container-x">
            <x-section-heading eyebrow="What drives us" title="Our <span class='text-outline'>values</span>" />
            <div class="grid gap-6 md:grid-cols-3" data-reveal-group>
                @foreach ([['gem', 'Authenticity', 'Only genuine bikes and OEM-grade parts, with paperwork and warranty you can trust.'], ['handshake', 'Honesty', 'Clear prices, clear advice. We tell you what you need — and what you do not.'], ['flame', 'Passion', 'We ride what we sell. That obsession shows in every handover and every service.']] as [$ic, $t, $d])
                    <div class="card card-hover p-8"><span class="mb-6 flex h-12 w-12 items-center justify-center rounded-xl bg-brand-500/15 text-brand-400"><i data-lucide="{{ $ic }}" class="h-6 w-6"></i></span><h3 class="font-display text-xl font-semibold">{{ $t }}</h3><p class="mt-3 text-sm leading-relaxed text-muted">{{ $d }}</p></div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="container-x py-16">
        <div class="glass flex flex-col items-start justify-between gap-6 rounded-card p-10 md:flex-row md:items-center">
            <div><h2 class="font-display text-3xl font-bold uppercase">Come say hello</h2><p class="mt-2 text-muted">{{ setting('showroom_address', setting('address', '123 Speedway Avenue, Tejgaon, Dhaka 1208')) }}</p></div>
            <div class="flex gap-3"><a href="{{ url('/contact') }}" class="btn-primary">Get in touch</a><a href="{{ url('/test-ride') }}" class="btn-ghost">Book a test ride</a></div>
        </div>
    </section>
@endsection
