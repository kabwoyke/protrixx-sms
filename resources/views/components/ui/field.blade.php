@props(['label', 'name', 'type' => 'text', 'hint' => null, 'error' => null])

@php
    $describedBy = trim(($hint ? $name.'-hint ' : '').($error ? $name.'-error' : ''));
@endphp

<div>
    <label for="{{ $name }}" class="block text-sm font-semibold">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
           @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
           @if ($error) aria-invalid="true" @endif
           {{ $attributes->merge(['class' => 'mt-1.5 block w-full rounded-lg border bg-surface-raised px-3.5 py-2.5 text-base text-content placeholder:text-muted focus:outline-2 focus:outline-offset-2 focus:outline-focus '.($error ? 'border-danger' : 'border-edge')]) }}>
    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-1.5 text-sm text-muted">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $name }}-error" role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $error }}</p>
    @endif
</div>
