@props(['class' => '', 'imgClass' => 'h-10 w-auto'])
@php
    $logoSetting = setting('site_logo');
    $logoSrc = $logoSetting ? asset_url($logoSetting) : asset('images/logo.png');
    $siteName = setting('site_name', 'Apex Motors');
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 '.$class]) }}>
    <img src="{{ $logoSrc }}" alt="{{ $siteName }}" class="{{ $imgClass }} shrink-0 object-contain">
</span>
