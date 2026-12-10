{{-- <x-admin.page-header title="Bikes" subtitle="Manage inventory"> <x-slot:actions> <a class="btn-primary btn-sm">New</a> </x-slot:actions> </x-admin.page-header> --}}
@props(['title', 'subtitle' => null])
<div {{ $attributes->merge(['class' => 'mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div><h1 class="font-display text-3xl font-bold tracking-tight">{{ $title }}</h1>@if ($subtitle)<p class="mt-1 text-sm text-muted">{{ $subtitle }}</p>@endif</div>
    @isset($actions)<div class="flex flex-wrap items-center gap-3">{{ $actions }}</div>@endisset
</div>
