<x-layouts.document :title="__('ui.errors.suspended.title')">
    <main id="main" class="mx-auto flex min-h-screen max-w-xl flex-col items-start justify-center gap-4 px-4 py-12">
        <p class="text-sm font-medium text-muted">403</p>
        <h1 class="text-3xl font-semibold">{{ __('ui.errors.suspended.title') }}</h1>
        <p class="text-muted">{{ __('ui.errors.suspended.message', ['school' => $schoolName]) }}</p>
    </main>
</x-layouts.document>
