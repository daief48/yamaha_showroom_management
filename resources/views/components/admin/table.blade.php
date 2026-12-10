{{-- <x-admin.table :headers="['Name','Price','']" > <tr>...</tr> </x-admin.table>
     Slots: default (tbody rows), toolbar (filters above), footer (pagination). Header cell may be 'Label|right' for right alignment. :empty="true" shows empty state. --}}
@props(['headers' => [], 'empty' => false, 'emptyText' => 'No records found.'])
<div {{ $attributes->merge(['class' => 'admin-card overflow-hidden']) }}>
    @isset($toolbar)<div class="flex flex-wrap items-center gap-3 border-b border-white/8 p-4">{{ $toolbar }}</div>@endisset
    <div class="overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            @if ($headers)
                <thead class="border-b border-white/8 bg-white/[0.02] text-[11px] uppercase tracking-[0.15em] text-muted">
                    <tr>@foreach ($headers as $h)@php [$ht, $al] = array_pad(explode('|', $h), 2, 'left'); @endphp<th scope="col" class="whitespace-nowrap px-5 py-3.5 font-semibold {{ $al === 'right' ? 'text-right' : '' }}">{{ $ht }}</th>@endforeach</tr>
                </thead>
            @endif
            <tbody class="divide-y divide-white/5 [&_td]:px-5 [&_td]:py-4 [&>tr]:transition [&>tr:hover]:bg-white/[0.02]">
                @if ($empty)
                    <tr><td colspan="{{ max(1, count($headers)) }}" class="!py-16 text-center text-muted"><i data-lucide="inbox" class="mx-auto mb-3 h-8 w-8"></i>{{ $emptyText }}</td></tr>
                @else
                    {{ $slot }}
                @endif
            </tbody>
        </table>
    </div>
    @isset($footer)<div class="border-t border-white/8 p-4">{{ $footer }}</div>@endisset
</div>
