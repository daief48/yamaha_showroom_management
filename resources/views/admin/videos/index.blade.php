@extends('layouts.admin')
@section('title', 'Videos / Blog')
@section('content')
<x-admin.page-header title="Videos / Blog" subtitle="Short videos & vlog posts shown on the storefront.">
    <x-slot:actions><a href="{{ route('admin.videos.create') }}" class="btn-primary btn-sm"><i data-lucide="plus" class="h-4 w-4"></i>New video</a></x-slot:actions>
</x-admin.page-header>
<x-admin.table :headers="['Thumbnail', 'Title', 'YouTube', 'Order', 'Status', 'Actions|right']" :empty="$videos->isEmpty()" empty-text="No videos yet. Add one to feature on the storefront.">
    @foreach ($videos as $v)
        <tr>
            <td><img src="{{ $v->thumbnail_url }}" alt="" class="h-14 w-24 rounded-lg object-cover"></td>
            <td><p class="font-medium">{{ $v->title }}</p>@if ($v->description)<p class="text-xs text-muted">{{ \Illuminate\Support\Str::limit($v->description, 70) }}</p>@endif</td>
            <td><a href="{{ $v->youtube_url }}" target="_blank" rel="noopener" class="block max-w-[220px] truncate text-xs text-brand-400 hover:text-brand-300">{{ $v->youtube_url }}</a></td>
            <td>{{ $v->sort }}</td>
            <td><x-badge :color="$v->is_active ? 'green' : 'gray'">{{ $v->is_active ? 'Active' : 'Hidden' }}</x-badge></td>
            <td><div class="flex justify-end gap-1">
                <a href="{{ route('admin.videos.edit', $v) }}" class="flex h-9 w-9 items-center justify-center rounded-lg text-muted hover:bg-white/5 hover:text-white" aria-label="Edit"><i data-lucide="pencil" class="h-4 w-4"></i></a>
                <x-admin.confirm-delete :action="route('admin.videos.destroy', $v)" title="Delete video?" text="The video and its uploaded thumbnail will be removed." icon-only />
            </div></td>
        </tr>
    @endforeach
    <x-slot:footer>{{ $videos->links() }}</x-slot:footer>
</x-admin.table>
@endsection
