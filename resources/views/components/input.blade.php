{{-- <x-input name="email" label="Email" type="email" :value="old('email')" hint="..." required /> Renders label + field + error. --}}
@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'required' => false, 'id' => null])
@php $id = $id ?? $name; $key = rtrim(str_replace(['[', ']'], ['.', ''], $name), '.'); @endphp
<div>
    @if ($label)<x-label :for="$id" :required="$required">{{ $label }}</x-label>@endif
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}" @if($type !== 'password' && $type !== 'file') value="{{ old($key, $value) }}" @endif
        @required($required) @error($key) aria-invalid="true" @enderror
        {{ $attributes->merge(['class' => 'field']) }}>
    @if ($hint)<p class="mt-1.5 text-xs text-muted">{{ $hint }}</p>@endif
    <x-error :name="$key" />
</div>
