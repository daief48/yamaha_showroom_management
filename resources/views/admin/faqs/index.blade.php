@extends('layouts.admin')
@section('title', 'FAQs')
@section('content')
<x-admin.page-header title="FAQs" subtitle="Use the arrows to change the order shown on the storefront.">
    <x-slot:actions><a href="{{ route('admin.faqs.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i>New FAQ</a></x-slot:actions>
</x-admin.page-header>
<x-admin.table :headers="['Order', 'Question', 'Status', 'Actions|right']" :empty="$faqs->isEmpty()" empty-text="No FAQs yet.">
    @foreach ($faqs as $f)
        <tr>
            <td><div class="flex items-center gap-1">
                <form method="POST" action="{{ route('admin.faqs.move', [$f, 'up']) }}">@csrf<button class="flex h-8 w-8 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white disabled:opacity-30" @disabled($loop->first) aria-label="Move up"><i data-lucide="arrow-up" class="h-4 w-4"></i></button></form>
                <form method="POST" action="{{ route('admin.faqs.move', [$f, 'down']) }}">@csrf<button class="flex h-8 w-8 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white disabled:opacity-30" @disabled($loop->last) aria-label="Move down"><i data-lucide="arrow-down" class="h-4 w-4"></i></button></form>
                <span class="ml-2 text-sm text-muted">{{ $loop->iteration }}</span>
            </div></td>
            <td class="max-w-xl"><p class="font-medium">{{ $f->question }}</p><p class="line-clamp-1 text-xs text-muted">{{ \Illuminate\Support\Str::limit(strip_tags($f->answer), 120) }}</p></td>
            <td><x-badge :color="$f->is_active ? 'green' : 'gray'">{{ $f->is_active ? 'Visible' : 'Hidden' }}</x-badge></td>
            <td><div class="flex justify-end gap-1">
                <a href="{{ route('admin.faqs.edit', $f) }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                <x-admin.confirm-delete :action="route('admin.faqs.destroy', $f)" title="Delete FAQ?" icon-only />
            </div></td>
        </tr>
    @endforeach
</x-admin.table>
@endsection
