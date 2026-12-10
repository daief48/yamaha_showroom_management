@props(['name', 'label' => null, 'value' => null, 'rows' => 4, 'required' => false, 'id' => null])
@php $id = $id ?? $name; @endphp
<div>
    @if ($label)<x-label :for="$id" :required="$required">{{ $label }}</x-label>@endif
    <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}" @required($required) @error($name) aria-invalid="true" @enderror {{ $attributes->merge(['class' => 'field resize-y']) }}>{{ old($name, $value) }}</textarea>
    <x-error :name="$name" />
</div>
