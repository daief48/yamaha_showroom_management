@extends('layouts.admin')
@section('title', 'Welcome')
@section('content')
    <div class="admin-card mx-auto mt-10 max-w-2xl p-10 text-center">
        <span class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-500/15 text-brand-400"><i data-lucide="hand" class="h-7 w-7"></i></span>
        <h1 class="font-display text-3xl font-bold">Welcome, {{ auth()->user()->name }}</h1>
        <p class="mt-3 text-muted">Use the sidebar to open the sections your role has access to.</p>
    </div>
@endsection
