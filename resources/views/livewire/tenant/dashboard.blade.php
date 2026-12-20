<div class="space-y-8">
    <div class="space-y-1">
        <p class="text-sm font-semibold uppercase tracking-wider text-muted">{{ $school->name }}</p>
        <h1 class="text-2xl font-bold sm:text-3xl">{{ __('ui.dashboard.greeting', ['name' => \Illuminate\Support\Str::of($user->name)->before(' ')]) }}</h1>
    </div>

    @if ($setupNeeded)
        <x-ui.card class="flex flex-wrap items-center justify-between gap-4 border-l-4 border-l-action">
            <div class="space-y-1">
                <h2 class="text-lg font-semibold">{{ __('ui.dashboard.setup_title') }}</h2>
                <p class="text-muted">{{ __('ui.dashboard.setup_text') }}</p>
            </div>
            <x-ui.button :href="route('onboarding')" wire:navigate>{{ __('ui.dashboard.setup_action') }}</x-ui.button>
        </x-ui.card>
    @endif

    @if ($panels === [])
        <x-ui.card class="space-y-1 text-center">
            <h2 class="text-lg font-semibold">{{ __('ui.dashboard.empty_title') }}</h2>
            <p class="text-muted">{{ __('ui.dashboard.empty_text') }}</p>
        </x-ui.card>
    @else
        <ul class="grid gap-4 sm:grid-cols-2">
            @foreach ($panels as $panel)
                <li wire:key="panel-{{ $panel }}">
                    <x-ui.card class="h-full space-y-3">
                        <div class="flex items-start gap-3">
                            <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-soft text-brand-soft-text">
                                <x-icon :name="['leadership' => 'chart', 'teaching' => 'book', 'finance' => 'wallet', 'administration' => 'document'][$panel]" class="size-6" />
                            </span>
                            <div>
                                <h2 class="text-lg font-semibold">{{ __('ui.dashboard.panels.'.$panel.'.title') }}</h2>
                                <p class="text-sm text-muted">{{ __('ui.dashboard.panels.'.$panel.'.text') }}</p>
                            </div>
                        </div>
                        @if ($panel === 'teaching')
                            @include('livewire.tenant.partials.teaching', ['home' => $teaching])
                        @else
                            <x-ui.badge variant="neutral">{{ __('ui.dashboard.coming_soon') }}</x-ui.badge>
                        @endif
                    </x-ui.card>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($shortcuts !== [])
        <section aria-labelledby="shortcuts-heading" class="space-y-3">
            <h2 id="shortcuts-heading" class="text-lg font-semibold">{{ __('ui.dashboard.shortcuts') }}</h2>
            <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($shortcuts as $item)
                    <li wire:key="shortcut-{{ $item['key'] }}">
                        <a href="{{ route($item['route']) }}" wire:navigate class="flex items-center gap-3 rounded-xl border border-edge-subtle bg-surface-raised px-4 py-3 text-sm font-medium transition-colors hover:bg-surface-muted">
                            <x-icon :name="$item['icon']" class="size-5 text-muted" />
                            {{ __('ui.nav.'.$item['key']) }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
