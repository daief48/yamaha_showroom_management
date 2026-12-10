@extends('layouts.admin')
@section('title', 'Pages')
@section('content')
<x-admin.page-header title="Content pages" subtitle="About, terms, privacy and other static pages.">
    <x-slot:actions><a href="{{ route('admin.pages.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i>New page</a></x-slot:actions>
</x-admin.page-header>
<x-admin.table :headers="['Title', 'Slug', 'Updated', 'Actions|right']" :empty="$pages->isEmpty()" empty-text="No pages yet.">
    @foreach ($pages as $p)
        <tr>
            <td class="font-medium">{{ $p->title }}</td>
            <td class="text-muted">/{{ $p->slug }}</td>
            <td class="text-sm text-muted">{{ $p->updated_at?->diffForHumans() }}</td>
            <td><div class="flex justify-end gap-1">
                <a href="{{ route('admin.pages.edit', $p) }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                @unless (in_array($p->slug, $protected, true))
                    <x-admin.confirm-delete :action="route('admin.pages.destroy', $p)" title="Delete page?" icon-only />
                @endunless
            </div></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $pages->links() }}</x-slot:footer>
</x-admin.table>
@endsection
