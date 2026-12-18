<div class="space-y-10">
    <section class="relative overflow-hidden rounded-3xl bg-linear-to-br from-primary-700 to-primary-900 px-6 py-12 text-white shadow-lg sm:px-12 sm:py-16">
        <div class="pointer-events-none absolute -right-20 -top-20 size-72 rounded-full bg-primary-500/25" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-24 right-24 size-56 rounded-full bg-primary-400/15" aria-hidden="true"></div>

        <div class="relative max-w-2xl">
            <p class="text-sm font-semibold uppercase tracking-wider text-primary-100">{{ config('app.name') }}</p>
            <h1 class="mt-3 text-3xl font-bold leading-tight sm:text-5xl">{{ __('ui.home.title') }}</h1>
            <p class="mt-4 text-lg text-primary-100">{{ __('ui.home.tagline') }}</p>

            <a href="#modules" class="mt-8 inline-flex items-center rounded-lg bg-white px-5 py-3 text-sm font-semibold text-primary-900 shadow-sm transition-colors hover:bg-primary-100">
                {{ __('ui.home.cta') }}
            </a>
        </div>
    </section>

    <section id="modules" aria-labelledby="modules-heading" class="scroll-mt-24">
        <div class="mb-5">
            <h2 id="modules-heading" class="text-xl font-bold sm:text-2xl">{{ __('ui.home.modules_title') }}</h2>
            <p class="mt-1 text-muted">{{ __('ui.home.modules_intro') }}</p>
        </div>

        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach (['learners' => 'users', 'curriculum' => 'book', 'assessment' => 'chart', 'reports' => 'document', 'fees' => 'wallet', 'messages' => 'chat'] as $module => $icon)
                <li wire:key="module-{{ $module }}">
                    <x-ui.card class="h-full">
                        <div class="flex items-start justify-between gap-3">
                            <span class="inline-flex size-11 items-center justify-center rounded-xl bg-brand-soft text-brand-soft-text">
                                <x-icon :name="$icon" class="size-6" />
                            </span>
                            <x-ui.badge variant="neutral">{{ __('ui.home.soon') }}</x-ui.badge>
                        </div>
                        <h3 class="mt-4 text-lg font-semibold">{{ __('ui.home.modules.'.$module.'.title') }}</h3>
                        <p class="mt-1 text-sm text-muted">{{ __('ui.home.modules.'.$module.'.text') }}</p>
                    </x-ui.card>
                </li>
            @endforeach
        </ul>
    </section>
</div>
