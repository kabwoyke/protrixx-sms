@props(['variant' => 'brand'])

@php
    $classes = 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '
        .match ($variant) {
            'neutral' => 'bg-surface-muted text-muted',
            'success' => 'bg-success-soft text-success-soft-text',
            default => 'bg-brand-soft text-brand-soft-text',
        };
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</span>
