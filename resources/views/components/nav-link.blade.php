@props(['href', 'icon' => null])

<a href="{{ $href }}" wire:navigate wire:current.exact="bg-surface-muted font-semibold text-content!"
   {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 whitespace-nowrap rounded-lg px-3 py-2 text-sm font-medium text-muted transition-colors hover:bg-surface-muted hover:text-content']) }}>
    @if ($icon)
        <x-icon :name="$icon" class="size-4 shrink-0" />
    @endif
    {{ $slot }}
</a>
