@extends('layouts.app')
@section('title', 'Videos & Vlog')
@section('meta_description', 'Watch our latest bike walkarounds, reviews, service tips and showroom vlogs.')
@section('main_class', '')
@section('content')
@include('partials.page-hero', ['crumb' => 'Videos', 'eyebrow' => 'Watch', 'title' => 'Videos <span class="text-outline">&amp; Vlog</span>', 'text' => 'Walkarounds, honest reviews, service tips and life around the showroom — tap any video to play it right here.', 'image' => 'images/hero/hero-night-naked.jpg'])

<section class="py-20">
    <div class="container-x">
        @if ($videos->isEmpty())
            <x-empty-state icon="video" title="No videos yet" text="We're putting together some great clips — check back soon." />
        @else
            <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-3" data-reveal-group>
                @foreach ($videos as $video)
                    @include('storefront.videos._card', ['video' => $video])
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
