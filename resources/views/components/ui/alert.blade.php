@props(['variant' => 'info'])

@php
    $classes = match ($variant) {
        'danger' => 'bg-danger-soft text-danger-soft-text',
        'success' => 'bg-success-soft text-success-soft-text',
        default => 'bg-brand-soft text-brand-soft-text',
    };
@endphp

<div role="{{ $variant === 'danger' ? 'alert' : 'status' }}" {{ $attributes->merge(['class' => 'rounded-xl px-4 py-3 text-sm font-medium '.$classes]) }}>
    {{ $slot }}
</div>
