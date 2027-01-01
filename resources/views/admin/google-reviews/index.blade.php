@extends('layouts.admin')
@section('title', 'Google Reviews')
@section('content')
<x-admin.page-header title="Google Reviews" subtitle="Customer reviews shown on the storefront. Add reviews from Google or create your own.">
    <x-slot:actions><a href="{{ route('admin.google-reviews.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i>Add review</a></x-slot:actions>
</x-admin.page-header>
<x-admin.table :headers="['Reviewer', 'Rating', 'Review', 'Source', 'Order', 'Status', 'Actions|right']" :empty="$reviews->isEmpty()" empty-text="No reviews yet. Add Google reviews or create your own.">
    @foreach ($reviews as $r)
        <tr>
            <td class="font-medium">{{ $r->reviewer_name }}</td>
            <td><span class="inline-flex items-center gap-1 text-amber-400"><i data-lucide="star" class="h-4 w-4 fill-current"></i>{{ $r->rating }}</span></td>
            <td><p class="max-w-xs truncate text-xs text-muted">{{ $r->body }}</p></td>
            <td><x-badge :color="$r->source === 'google' ? 'blue' : 'gray'">{{ ucfirst($r->source) }}</x-badge></td>
            <td>{{ $r->sort }}</td>
            <td><x-badge :color="$r->is_active ? 'green' : 'gray'">{{ $r->is_active ? 'Active' : 'Hidden' }}</x-badge></td>
            <td><div class="flex justify-end gap-1">
                <a href="{{ route('admin.google-reviews.edit', $r) }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                <x-admin.confirm-delete :action="route('admin.google-reviews.destroy', $r)" title="Delete review?" text="This review will be permanently removed." icon-only />
            </div></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $reviews->links() }}</x-slot:footer>
</x-admin.table>
@endsection
