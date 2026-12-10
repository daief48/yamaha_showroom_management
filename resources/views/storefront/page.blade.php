@extends('layouts.app')
@section('title', $page->title)
@section('main_class', '')
@section('content')
@include('partials.page-hero', ['crumb' => $page->title, 'eyebrow' => 'Information', 'title' => e($page->title)])
<section class="py-20">
    <div class="container-x max-w-3xl">
        <div class="prose-dark rounded-card border border-white/10 bg-ink-900 p-6 sm:p-10">{!! \App\Support\HtmlSanitizer::clean($page->body) !!}</div>
        <p class="mt-6 text-xs text-muted">Last updated {{ $page->updated_at?->format('d M Y') }}</p>
    </div>
</section>
@endsection
