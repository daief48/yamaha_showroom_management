{{-- Usage: @include('auth.partials.field', ['name'=>'email','label'=>'Email','type'=>'email','autocomplete'=>'email']) --}}
@php($type = $type ?? 'text')
<div>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-white/80">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
           @if($type !== 'password') value="{{ old($name, $value ?? '') }}" @endif
           @if(! empty($autocomplete)) autocomplete="{{ $autocomplete }}" @endif
           @if(! empty($placeholder)) placeholder="{{ $placeholder }}" @endif
           @if(! empty($required)) required @endif
           @if(! empty($autofocus)) autofocus @endif
           class="w-full rounded-xl border bg-white/5 px-4 py-3 text-white placeholder-white/30 outline-none transition focus:border-brand-500 focus:bg-white/10 focus:ring-2 focus:ring-brand-500/30 {{ $errors->has($name) ? 'border-brand-500' : 'border-white/10' }}">
    @error($name)
        <p class="mt-1.5 text-sm text-brand-400" role="alert">{{ $message }}</p>
    @enderror
</div>
