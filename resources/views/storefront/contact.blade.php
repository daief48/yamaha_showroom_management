@extends('layouts.app')
@section('title', 'Contact')
@section('main_class', '')
@section('content')
@php
    $phone = setting('showroom_phone', setting('phone', '+880 1700-000000'));
    $email = setting('showroom_email', setting('email', 'hello@apexmotors.test'));
    $address = setting('showroom_address', setting('address', '123 Speedway Avenue, Tejgaon, Dhaka 1208'));
    $hours = setting('opening_hours', 'Sat – Thu · 10:00 AM – 8:00 PM');
    $map = setting('map_embed_url');
@endphp
@include('partials.page-hero', ['crumb' => 'Contact', 'eyebrow' => 'Get in touch', 'title' => 'Let\'s talk <span class="text-outline">bikes</span>', 'text' => 'Questions about a bike, an order or a service slot? Drop us a line — we usually reply within a few hours.', 'image' => 'images/hero/hero-sunset-ride.jpg'])

<section class="py-20">
    <div class="container-x grid gap-12 lg:grid-cols-[1fr_1.3fr]">
        <div class="space-y-4" data-reveal-group>
            @foreach ([['map-pin', 'Showroom', $address, null], ['phone', 'Call us', $phone, 'tel:'.preg_replace('/[^\d+]/', '', $phone)], ['mail', 'Email', $email, 'mailto:'.$email], ['clock', 'Opening hours', $hours, null]] as [$ic, $t, $v, $href])
                <div class="card flex items-start gap-5 p-6">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-brand-500/15 text-brand-400"><i data-lucide="{{ $ic }}" class="h-5 w-5"></i></span>
                    <div><p class="text-xs font-semibold uppercase tracking-[0.2em] text-muted">{{ $t }}</p>@if($href)<a href="{{ $href }}" class="mt-1 block font-display text-lg font-semibold hover:text-brand-400">{{ $v }}</a>@else<p class="mt-1 font-display text-lg font-semibold">{{ $v }}</p>@endif</div>
                </div>
            @endforeach
            <div class="overflow-hidden rounded-card border border-white/10">
                @if ($map)
                    <iframe src="{{ $map }}" title="Showroom location" class="h-64 w-full border-0 grayscale invert-[.9] contrast-[.9]" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                @else
                    <div class="relative flex h-64 items-center justify-center bg-ink-900 bg-grid"><div class="text-center"><i data-lucide="map-pinned" class="mx-auto h-8 w-8 text-brand-500"></i><p class="mt-3 px-6 text-sm text-muted">{{ $address }}</p><a target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($address) }}" class="mt-4 inline-block text-xs font-semibold uppercase tracking-widest text-brand-400 hover:underline">Open in Maps</a></div></div>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('contact.send') }}" class="card space-y-5 p-6 sm:p-10" novalidate>
            @csrf
            <h2 class="font-display text-2xl font-bold uppercase">Send a message</h2>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="name" label="Your name" required autocomplete="name" placeholder="John Rider" />
                <x-input name="email" type="email" label="Email" required autocomplete="email" placeholder="you@example.com" />
                <x-input name="phone" type="tel" label="Phone" autocomplete="tel" placeholder="+880 1XXX-XXXXXX" />
                <x-input name="subject" label="Subject" required placeholder="Test ride enquiry" />
            </div>
            <x-textarea name="message" label="Message" rows="6" required placeholder="Tell us how we can help…" />
            <div class="hidden" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
            <button type="submit" class="btn-primary btn-lg w-full sm:w-auto">Send message <i data-lucide="send" class="h-4 w-4"></i></button>
        </form>
    </div>
</section>
@endsection
