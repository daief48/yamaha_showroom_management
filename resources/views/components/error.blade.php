@props(['name'])
@error($name)<p {{ $attributes->merge(['class' => 'form-error']) }} role="alert">{{ $message }}</p>@enderror
