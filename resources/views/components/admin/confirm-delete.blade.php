{{-- <x-admin.confirm-delete :action="route('admin.bikes.destroy',$bike)" title="Delete bike?" text="..." label="Delete" icon-only />
     Renders a trigger button + modal containing a DELETE form (with @csrf). --}}
@props(['action', 'title' => 'Delete this record?', 'text' => 'This action cannot be undone.', 'label' => 'Delete', 'iconOnly' => false, 'method' => 'DELETE'])
@php $name = 'cd-'.md5($action.microtime()); @endphp
<button type="button" @click="$dispatch('open-modal','{{ $name }}')" {{ $attributes->merge(['class' => $iconOnly ? 'flex h-9 w-9 items-center justify-center rounded-lg text-muted transition hover:bg-red-500/15 hover:text-red-400' : 'btn-dark btn-sm !text-red-400']) }} aria-label="{{ $label }}">
    <i data-lucide="trash-2" class="h-4 w-4"></i>@unless($iconOnly){{ $label }}@endunless
</button>
<x-modal :name="$name" max="max-w-md">
    <div class="text-center">
        <span class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-red-500/15 text-red-400"><i data-lucide="alert-triangle" class="h-6 w-6"></i></span>
        <h3 class="font-display text-xl font-semibold">{{ $title }}</h3>
        <p class="mt-2 text-sm text-muted">{{ $text }}</p>
        <form method="POST" action="{{ $action }}" class="mt-6 flex justify-center gap-3">
            @csrf @method($method)
            <button type="button" class="btn-ghost" @click="$dispatch('close-modal','{{ $name }}')">Cancel</button>
            <button type="submit" class="btn-primary !bg-red-600 hover:!bg-red-500">{{ $label }}</button>
        </form>
    </div>
</x-modal>
