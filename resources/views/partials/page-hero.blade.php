{{-- @include('partials.page-hero', ['eyebrow'=>..., 'title'=>'HTML title', 'text'=>..., 'image'=>'images/...']) --}}
<section class="relative isolate overflow-hidden pb-20 pt-40 noise" data-hero>
    <img data-hero-bg src="{{ asset($image ?? 'images/hero/hero-night-naked.jpg') }}" alt="" class="absolute inset-0 -z-20 h-full w-full object-cover">
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ink-950 via-ink-950/70 to-ink-950/50"></div>
    <div class="absolute -right-24 top-10 -z-10 h-80 w-80 rounded-full bg-brand-500/20 blur-[120px]"></div>
    <div class="container-x">
        <x-breadcrumb :items="[$crumb => null]" class="mb-8" data-hero-fade />
        <p class="eyebrow mb-6" data-hero-fade>{{ $eyebrow }}</p>
        <h1 class="display-lg max-w-4xl"><span class="split-line"><span>{!! $title !!}</span></span></h1>
        @isset($text)<p class="mt-6 max-w-2xl text-lg text-white/70" data-hero-fade>{{ $text }}</p>@endisset
    </div>
</section>
