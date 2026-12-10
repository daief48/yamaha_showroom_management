@extends('layouts.app')
@section('title', 'Book a test ride')
@section('main_class', '')
@section('content')
@include('partials.page-hero', ['crumb' => 'Test ride', 'eyebrow' => 'Feel it first', 'title' => 'Book a <span class="text-outline">test ride</span>', 'text' => 'Pick a bike, choose a slot and our team will have it fuelled and waiting.'])
<section class="py-16">
    <div class="container-x grid gap-10 lg:grid-cols-[1.2fr_1fr]">
        <div class="card p-6 sm:p-8">
            @guest
                <x-empty-state icon="lock" title="Log in to book a test ride" text="An account lets you track and cancel your bookings." action-label="Log in" :action-url="route('login')" />
                <p class="mt-4 text-center text-sm text-muted">New here? <a href="{{ route('register') }}" class="text-brand-400 underline">Create an account</a></p>
            @else
                <form method="POST" action="{{ route('test-ride.store') }}" class="grid gap-5 sm:grid-cols-2" novalidate>
                    @csrf
                    <div class="sm:col-span-2">
                        <label class="label" for="bike_id">Bike</label>
                        <select id="bike_id" name="bike_id" class="field" required>
                            <option value="">Choose a bike…</option>
                            @foreach ($bikes as $b)<option value="{{ $b->id }}" @selected((int) old('bike_id', $selected?->id) === $b->id)>{{ trim(($b->brand?->name ?? '').' '.$b->name) }}@if($b->model_year) ({{ $b->model_year }})@endif</option>@endforeach
                        </select><x-error name="bike_id" />
                    </div>
                    <x-input name="name" label="Full name" :value="old('name', auth()->user()->name)" required />
                    <x-input name="phone" label="Phone" type="tel" :value="old('phone', auth()->user()->phone)" required />
                    <x-input name="preferred_date" label="Preferred date" type="date" :value="old('preferred_date')" min="{{ $minDate }}" max="{{ $maxDate }}" required />
                    <div>
                        <label class="label" for="time_slot">Time slot</label>
                        <select id="time_slot" name="time_slot" class="field" required>
                            <option value="">Select a slot…</option>
                            @foreach ($slots as $s)<option value="{{ $s }}" @selected(old('time_slot') === $s)>{{ $s }}</option>@endforeach
                        </select><x-error name="time_slot" />
                    </div>
                    <div class="sm:col-span-2"><x-textarea name="notes" label="Notes (optional)" rows="3" :value="old('notes')" /></div>
                    <div class="sm:col-span-2"><button class="btn-primary btn-lg" type="submit"><i data-lucide="key-round" class="h-5 w-5"></i> Request test ride</button></div>
                </form>
            @endguest
        </div>

        <aside class="space-y-6">
            @auth
                <div class="card p-6">
                    <h2 class="font-display text-lg font-bold">Your upcoming test rides</h2>
                    @forelse ($upcoming as $t)
                        <div class="mt-4 flex items-start justify-between gap-3 rounded-xl border border-white/10 p-4">
                            <div>
                                <p class="font-semibold">{{ $t->bike?->full_name ?? 'Bike' }}</p>
                                <p class="text-xs text-muted">{{ $t->preferred_date->format('D, d M Y') }} · {{ $t->time_slot }}</p>
                                <x-status-badge :status="$t->status" class="mt-2" />
                            </div>
                            <form method="POST" action="{{ route('test-ride.destroy', $t) }}" onsubmit="return confirm('Cancel this test ride?')">@csrf @method('DELETE')<button class="btn-ghost btn-sm" type="submit">Cancel</button></form>
                        </div>
                    @empty
                        <p class="mt-3 text-sm text-muted">No upcoming bookings.</p>
                    @endforelse
                </div>
            @endauth
            <div class="card p-6 text-sm text-white/70">
                <h2 class="font-display text-lg font-bold text-white">Before you ride</h2>
                <ul class="mt-3 list-disc space-y-2 pl-5"><li>Bring a valid driving licence.</li><li>Riding gear is available at the showroom.</li><li>You can book up to 60 days ahead; one rider per slot.</li></ul>
                @if (setting('showroom_address'))<p class="mt-4 text-muted"><i data-lucide="map-pin" class="mr-1 inline h-4 w-4"></i>{{ setting('showroom_address') }}</p>@endif
            </div>
        </aside>
    </div>
</section>
@endsection
