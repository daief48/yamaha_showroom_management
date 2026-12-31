@props(['class' => '', 'imgClass' => 'h-10 w-auto', 'textClass' => 'font-display text-xl font-bold uppercase tracking-tight'])
@php
    // Dynamic logo: whatever the admin uploads in Settings → General → Logo is used.
    // If no logo is set, fall back to the site name as text (no placeholder image).
    $logoSetting = setting('site_logo');
    $logoSrc = filled($logoSetting) ? asset_url($logoSetting) : null;
    $siteName = setting('site_name', 'Apex Motors');
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 '.$class]) }}>
    @if ($logoSrc)
        <img src="{{ $logoSrc }}" alt="{{ $siteName }}" class="{{ $imgClass }} shrink-0 object-contain">
    @else
        <span class="{{ $textClass }}">{{ $siteName }}</span>
    @endif
</span>
