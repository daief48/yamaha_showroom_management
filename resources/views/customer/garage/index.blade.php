@extends('customer.layout')
@section('title', 'My Garage')
@section('customer_content')
<div class="mb-6 flex items-center justify-between"><h2 class="font-display text-xl font-semibold">My Garage</h2><a href="{{ route('garage.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i> Add bike</a></div>
@if ($bikes->isEmpty())
    <x-empty-state icon="warehouse" title="Your garage is empty" text="Add the bikes you own to book services faster and keep a full service history." action-label="Add your first bike" :action-url="route('garage.create')" />
@else
    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3" data-reveal-group>
        @foreach ($bikes as $b)
            <a href="{{ route('garage.show', $b) }}" class="card card-hover overflow-hidden">
                <div class="aspect-[16/10] bg-ink-800"><img src="{{ $b->image_url }}" alt="{{ $b->display_name }}" class="h-full w-full object-cover" loading="lazy"></div>
                <div class="p-5">
                    <p class="font-display text-lg font-semibold">{{ $b->display_name }}</p>
                    <p class="mt-1 text-xs text-muted">{{ $b->reg_no ?: 'No registration added' }}@if($b->odometer) · {{ number_format($b->odometer) }} km @endif</p>
                    <p class="mt-3 text-xs text-white/60">{{ $b->service_bookings_count }} service {{ Str::plural('visit', $b->service_bookings_count) }}</p>
                </div>
            </a>
        @endforeach
    </div>
    <div class="mt-8"><x-pagination :paginator="$bikes" /></div>
@endif
@endsection
