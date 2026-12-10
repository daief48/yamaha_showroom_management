@extends('customer.layout')
@section('title', $bike->display_name)
@section('customer_content')
<div class="space-y-6">
    <div class="card overflow-hidden md:flex">
        <div class="md:w-72"><img src="{{ $bike->image_url }}" alt="{{ $bike->display_name }}" class="h-full max-h-64 w-full object-cover md:max-h-none"></div>
        <div class="flex-1 p-6">
            <h2 class="font-display text-2xl font-bold">{{ $bike->display_name }}</h2>
            <dl class="mt-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                <div><dt class="text-xs text-muted">Registration</dt><dd>{{ $bike->reg_no ?: '-' }}</dd></div>
                <div><dt class="text-xs text-muted">Color</dt><dd>{{ $bike->color ?: '-' }}</dd></div>
                <div><dt class="text-xs text-muted">Engine</dt><dd>{{ $bike->engine_cc ? $bike->engine_cc.' cc' : '-' }}</dd></div>
                <div><dt class="text-xs text-muted">Odometer</dt><dd>{{ $bike->odometer !== null ? number_format($bike->odometer).' km' : '-' }}</dd></div>
            </dl>
            @if ($bike->notes)<p class="mt-4 text-sm text-muted">{{ $bike->notes }}</p>@endif
            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('service.book') }}" class="btn-primary btn-sm">Book a service</a>
                <a href="{{ route('garage.edit', $bike) }}" class="btn-ghost btn-sm">Edit</a>
                <x-admin.confirm-delete :action="route('garage.destroy', $bike)" title="Remove this bike?" text="Past service records stay, but are no longer linked to this bike." label="Remove" />
            </div>
        </div>
    </div>
    <div class="card p-6">
        <h3 class="font-display text-lg font-semibold">Service history</h3>
        @if ($history->isEmpty())
            <p class="mt-3 text-sm text-muted">No services yet for this bike.</p>
        @else
            <ul class="mt-4 divide-y divide-white/10">
                @foreach ($history as $b)
                    <li><a href="{{ route('customer.services.show', $b) }}" class="flex items-center justify-between gap-3 py-3 transition hover:text-brand-400">
                        <div><p class="font-medium">{{ $b->service->name }}</p><p class="text-xs text-muted">{{ $b->scheduled_date->format('d M Y') }} · {{ $b->booking_no }}</p></div>
                        <div class="text-right"><x-status-badge :status="$b->service_status" /><p class="mt-1 text-xs text-muted">{{ money($b->final_cost ?? $b->estimated_cost) }}</p></div>
                    </a></li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection
