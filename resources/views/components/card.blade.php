@props(['padding' => 'p-6', 'hover' => false])
<div {{ $attributes->merge(['class' => 'card '.$padding.($hover ? ' card-hover' : '')]) }}>{{ $slot }}</div>
