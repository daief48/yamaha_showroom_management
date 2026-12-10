@extends('layouts.app')
@section('title', 'FAQ')
@section('main_class', '')
@section('content')
@include('partials.page-hero', ['crumb' => 'FAQ', 'eyebrow' => 'Help center', 'title' => 'Frequently asked <span class="text-outline">questions</span>', 'text' => 'Everything you need to know about buying, financing, servicing and delivery.', 'image' => 'images/hero/hero-night-naked.jpg'])
<section class="py-20">
    <div class="container-x max-w-3xl" x-data="{ open: 0 }">
        <div class="divide-y divide-white/10 overflow-hidden rounded-card border border-white/10 bg-ink-900" data-reveal-group>
            @foreach ($faqs as $i => $f)
                <div>
                    <h2><button type="button" class="flex w-full items-center justify-between gap-6 px-6 py-5 text-left font-display text-lg font-semibold transition hover:text-brand-400 sm:px-8" @click="open = open === {{ $i + 1 }} ? 0 : {{ $i + 1 }}" :aria-expanded="open === {{ $i + 1 }}">
                        {{ $f->question }}
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-white/15 transition duration-300" :class="open === {{ $i + 1 }} && 'rotate-45 border-brand-500 bg-brand-500'"><i data-lucide="plus" class="h-4 w-4"></i></span>
                    </button></h2>
                    <div x-cloak x-show="open === {{ $i + 1 }}" x-collapse><div class="prose-dark px-6 pb-6 text-sm sm:px-8">{!! nl2br(e($f->answer)) !!}</div></div>
                </div>
            @endforeach
        </div>
        <div class="mt-12 text-center"><p class="text-muted">Still need help?</p><a href="{{ url('/contact') }}" class="btn-primary mt-4">Contact us</a></div>
    </div>
</section>
@endsection
