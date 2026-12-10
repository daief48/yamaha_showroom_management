@extends('layouts.admin')
@section('title', 'Banners')
@section('content')
<x-admin.page-header title="Homepage banners" subtitle="Hero slides shown on the storefront home page.">
    <x-slot:actions><a href="{{ route('admin.banners.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i>New banner</a></x-slot:actions>
</x-admin.page-header>
<x-admin.table :headers="['Image', 'Title', 'CTA', 'Order', 'Status', 'Actions|right']" :empty="$banners->isEmpty()" empty-text="No banners yet. Create one to feature on the homepage.">
    @foreach ($banners as $b)
        <tr>
            <td><img src="{{ $b->image_url }}" alt="" class="h-14 w-24 rounded-lg object-cover"></td>
            <td><p class="font-medium">{{ $b->title }}</p><p class="text-xs text-muted">{{ $b->subtitle }}</p></td>
            <td class="text-sm text-muted">{{ $b->cta_text ?: '-' }}<br><span class="text-xs">{{ $b->cta_url }}</span></td>
            <td>{{ $b->sort }}</td>
            <td><x-badge :color="$b->is_active ? 'green' : 'gray'">{{ $b->is_active ? 'Active' : 'Hidden' }}</x-badge></td>
            <td><div class="flex justify-end gap-1">
                <a href="{{ route('admin.banners.edit', $b) }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                <x-admin.confirm-delete :action="route('admin.banners.destroy', $b)" title="Delete banner?" text="The banner and its image will be removed." icon-only />
            </div></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $banners->links() }}</x-slot:footer>
</x-admin.table>
@endsection
