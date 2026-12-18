<button type="button" x-data="themeToggle" x-on:click="cycle()"
        aria-label="{{ __('ui.theme.toggle') }}" title="{{ __('ui.theme.toggle') }}"
        class="inline-flex size-9 items-center justify-center rounded-lg border border-edge-subtle text-content transition-colors hover:bg-surface-muted">
    <span x-show="preference === 'light'"><x-icon name="sun" /><span class="sr-only">{{ __('ui.theme.light') }}</span></span>
    <span x-show="preference === 'dark'" x-cloak><x-icon name="moon" /><span class="sr-only">{{ __('ui.theme.dark') }}</span></span>
    <span x-show="preference === 'system'" x-cloak><x-icon name="monitor" /><span class="sr-only">{{ __('ui.theme.system') }}</span></span>
</button>
