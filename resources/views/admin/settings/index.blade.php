@extends('layouts.admin')
@section('title', 'Settings')
@section('content')
@php
    $days = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
    $tab = request('tab', array_key_first($groups));
    if (! isset($groups[$tab])) { $tab = array_key_first($groups); }
@endphp
<x-admin.page-header title="Settings" subtitle="Site-wide configuration. Changes apply immediately." />
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" x-data="{ tab: '{{ $tab }}' }">
    @csrf @method('PUT')
    <input type="hidden" name="tab" :value="tab">
    <div class="mb-6 flex flex-wrap gap-2" role="tablist">
        @foreach ($groups as $gk => $g)
            <button type="button" role="tab" @click="tab='{{ $gk }}'" :class="tab==='{{ $gk }}' ? 'border-brand-500 bg-brand-500/15 text-white' : 'border-white/10 text-muted hover:text-white'" class="inline-flex items-center gap-2 rounded-xl border px-4 py-2 text-sm font-medium transition">
                <i data-lucide="{{ $g['icon'] }}" class="h-4 w-4"></i>{{ $g['label'] }}
            </button>
        @endforeach
    </div>

    @foreach ($groups as $gk => $g)
        <section x-show="tab==='{{ $gk }}'" @unless($gk === $tab) x-cloak @endunless class="admin-card grid gap-5 p-6 sm:grid-cols-2">
            @foreach ($g['fields'] as $key => $f)
                @php $val = old($key, $values[$key] ?? null); @endphp
                @switch($f['type'])
                    @case('bool')
                        <label class="flex items-center gap-3 self-end py-3 text-sm"><input type="hidden" name="{{ $key }}" value="0"><input type="checkbox" name="{{ $key }}" value="1" class="h-4 w-4 accent-red-600" @checked((string) $val === '1')>{{ $f['label'] }}</label>
                        @break
                    @case('textarea')
                        <div class="sm:col-span-2">
                            <x-label :for="$key">{{ $f['label'] }}</x-label>
                            <textarea name="{{ $key }}" id="{{ $key }}" rows="4" class="field">{{ $val }}</textarea>
                            @if (! empty($f['hint']))<p class="mt-1.5 text-xs text-muted">{{ $f['hint'] }}</p>@endif
                            <x-error :name="$key" />
                        </div>
                        @break
                    @case('image')
                        <div>
                            <x-label :for="$key">{{ $f['label'] }}</x-label>
                            @if ($val)<img src="{{ asset_url($val) }}" alt="" class="mb-2 h-14 rounded-lg bg-white/5 object-contain p-1">@endif
                            <input type="file" name="{{ $key }}" id="{{ $key }}" accept="image/*" class="field">
                            <x-error :name="$key" />
                        </div>
                        @break
                    @case('secret')
                        <x-input type="password" :name="$key" :label="$f['label']" autocomplete="new-password" :placeholder="($hasSecret[$key] ?? false) ? '•••••••• (saved)' : ''" :hint="$f['hint'] ?? null" />
                        @break
                    @case('days')
                        @php $sel = old($key) !== null ? (array) old($key) : array_filter(explode(',', (string) ($values[$key] ?? ''))); @endphp
                        <fieldset class="sm:col-span-2"><legend class="label">{{ $f['label'] }}</legend>
                            <div class="flex flex-wrap gap-4">@foreach ($days as $d)<label class="flex items-center gap-2 text-sm capitalize"><input type="checkbox" name="{{ $key }}[]" value="{{ $d }}" class="h-4 w-4 accent-red-600" @checked(in_array($d, (array) $sel))>{{ $d }}</label>@endforeach</div>
                        </fieldset>
                        @break
                    @default
                        <x-input :type="$f['type']" :name="$key" :label="$f['label']" :value="$val" :hint="$f['hint'] ?? null" :step="$f['step'] ?? null" />
                @endswitch
            @endforeach
        </section>
    @endforeach

    <div class="mt-6 flex justify-end"><button class="btn-primary">Save settings</button></div>
</form>
@endsection
