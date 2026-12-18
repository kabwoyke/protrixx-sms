<x-layouts.document :title="__('ui.errors.'.$code.'.title')">
    <main id="main" class="mx-auto flex min-h-screen max-w-xl flex-col items-start justify-center gap-4 px-4 py-12">
        <p class="text-sm font-medium text-muted">{{ $code }}</p>
        <h1 class="text-3xl font-semibold">{{ __('ui.errors.'.$code.'.title') }}</h1>
        <p class="text-muted">{{ __('ui.errors.'.$code.'.message') }}</p>
        <x-ui.button :href="url('/')">{{ __('ui.back_home') }}</x-ui.button>
    </main>
</x-layouts.document>
