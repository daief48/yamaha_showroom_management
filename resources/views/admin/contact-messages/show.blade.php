@extends('layouts.admin')
@section('title', 'Message')
@section('content')
<x-admin.page-header :title="$message->subject ?: 'Message from '.$message->name" :subtitle="'Received '.$message->created_at?->format('d M Y, H:i')">
    <x-slot:actions>
        <a href="{{ route('admin.contact-messages.index') }}" class="btn-ghost btn-sm">Back</a>
        <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.($message->subject ?: 'Your enquiry')) }}" class="btn-dark btn-sm"><i data-lucide="reply" class="h-4 w-4"></i>Reply by email</a>
        <form method="POST" action="{{ route('admin.contact-messages.handled', $message) }}">@csrf<button class="btn-primary btn-sm">{{ $message->handled_at ? 'Reopen' : 'Mark handled' }}</button></form>
        <form method="POST" action="{{ route('admin.contact-messages.unread', $message) }}">@csrf<button class="btn-ghost btn-sm">Mark unread</button></form>
        <x-admin.confirm-delete :action="route('admin.contact-messages.destroy', $message)" title="Delete message?" />
    </x-slot:actions>
</x-admin.page-header>
<div class="grid gap-6 lg:grid-cols-3">
    <div class="admin-card p-6 lg:col-span-2"><p class="whitespace-pre-line leading-relaxed">{{ $message->message }}</p></div>
    <div class="admin-card space-y-3 p-6 text-sm">
        <div><p class="text-xs uppercase tracking-wider text-muted">Name</p><p>{{ $message->name }}</p></div>
        <div><p class="text-xs uppercase tracking-wider text-muted">Email</p><a class="text-brand-400 hover:underline" href="mailto:{{ $message->email }}">{{ $message->email }}</a></div>
        @if ($message->phone)<div><p class="text-xs uppercase tracking-wider text-muted">Phone</p><a class="hover:underline" href="tel:{{ $message->phone }}">{{ $message->phone }}</a></div>@endif
        <div><p class="text-xs uppercase tracking-wider text-muted">Status</p>{{ $message->handled_at ? 'Handled '.$message->handled_at->diffForHumans() : 'Open' }}</div>
    </div>
</div>
@endsection
