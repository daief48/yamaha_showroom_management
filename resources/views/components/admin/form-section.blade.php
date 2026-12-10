{{-- <x-admin.form-section title="Pricing" description="..."> fields </x-admin.form-section> --}}
@props(['title', 'description' => null])
<section {{ $attributes->merge(['class' => 'admin-card grid gap-6 p-6 lg:grid-cols-[260px_1fr] lg:gap-10']) }}>
    <div><h2 class="font-display text-lg font-semibold">{{ $title }}</h2>@if ($description)<p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $description }}</p>@endif</div>
    <div class="grid gap-5 sm:grid-cols-2 [&>.col-span-full]:sm:col-span-2">{{ $slot }}</div>
</section>
