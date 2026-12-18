@props(['variant' => 'brand'])

@php
    $classes = 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium '
        .($variant === 'neutral' ? 'bg-surface-muted text-muted' : 'bg-brand-soft text-brand-soft-text');
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</span>
