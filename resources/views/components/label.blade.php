@props(['for' => null, 'required' => false])
<label @if($for) for="{{ $for }}" @endif {{ $attributes->merge(['class' => 'label']) }}>{{ $slot }}@if($required)<span class="text-brand-500"> *</span>@endif</label>
