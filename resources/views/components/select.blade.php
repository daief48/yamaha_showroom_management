{{-- <x-select name="city" label="City" :options="['dhaka' => 'Dhaka']" :value="old('city')" placeholder="Choose…" /> or put <option>s in the slot --}}
@props(['name', 'label' => null, 'options' => null, 'value' => null, 'placeholder' => null, 'required' => false, 'id' => null])
@php $id = $id ?? $name; $current = old($name, $value); @endphp
<div>
    @if ($label)<x-label :for="$id" :required="$required">{{ $label }}</x-label>@endif
    <select name="{{ $name }}" id="{{ $id }}" @required($required) @error($name) aria-invalid="true" @enderror {{ $attributes->merge(['class' => 'field']) }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @if ($options)
            @foreach ($options as $k => $v)<option value="{{ $k }}" @selected((string) $current === (string) $k)>{{ $v }}</option>@endforeach
        @else
            {{ $slot }}
        @endif
    </select>
    <x-error :name="$name" />
</div>
