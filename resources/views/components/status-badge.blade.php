{{-- <x-status-badge :status="$order->status" /> accepts a string or an App\Enums backed enum (uses ->label() / ->color() when present) --}}
@props(['status', 'label' => null])
@php
    $raw = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $text = $label ?? (is_object($status) && method_exists($status, 'label') ? $status->label() : ucwords(str_replace(['_', '-'], ' ', $raw)));
    $enumColor = is_object($status) && method_exists($status, 'color') ? $status->color() : null;
    $auto = match (true) {
        in_array($raw, ['paid', 'delivered', 'completed', 'confirmed', 'approved', 'active', 'success', 'in_stock']) => 'green',
        in_array($raw, ['pending', 'unpaid', 'processing', 'received', 'in_progress', 'quality_check', 'warning', 'low_stock']) => 'amber',
        in_array($raw, ['shipped', 'info', 'partially_refunded']) => 'blue',
        in_array($raw, ['cancelled', 'failed', 'rejected', 'refunded', 'inactive', 'out_of_stock']) => 'red',
        default => 'gray',
    };
    $color = $enumColor ?: $auto;
    $color = ['success' => 'green', 'danger' => 'red', 'warning' => 'amber', 'info' => 'blue', 'primary' => 'red', 'secondary' => 'gray', 'orange' => 'amber', 'yellow' => 'amber', 'sky' => 'blue', 'emerald' => 'green'][$color] ?? $color;
@endphp
<x-badge :color="$color" {{ $attributes }}><span class="h-1.5 w-1.5 rounded-full bg-current"></span>{{ $text }}</x-badge>
