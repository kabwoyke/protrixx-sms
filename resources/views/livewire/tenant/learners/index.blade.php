<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ __('ui.learners.title') }}</h1>
            <p class="text-muted">{{ __('ui.learners.intro') }}</p>
        </div>
        @if ($canManage)
            <a href="{{ route('learners.create') }}" wire:navigate class="inline-flex min-h-11 items-center rounded-lg bg-primary-700 px-4 py-2 font-semibold text-white hover:bg-primary-800">{{ __('ui.learners.add') }}</a>
        @endif
    </div>

    <div>
        <label for="search" class="block text-sm font-semibold">{{ __('ui.learners.search') }}</label>
        <input id="search" type="search" wire:model.live.debounce.400ms="search" placeholder="{{ __('ui.learners.search_hint') }}" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
    </div>

    <ul class="space-y-3">
        @forelse ($learners as $learner)
            <li wire:key="learner-{{ $learner->id }}">
                <a href="{{ route('learners.show', $learner) }}" wire:navigate class="block">
                    <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $learner->fullName() }}</p>
                            <p class="text-sm text-muted">{{ __('ui.learners.admission_no') }} {{ $learner->admission_no }}</p>
                        </div>
                        <x-ui.badge variant="neutral">{{ __('ui.learners.status.'.$learner->status) }}</x-ui.badge>
                    </x-ui.card>
                </a>
            </li>
        @empty
            <li><x-ui.card>{{ $search === '' ? __('ui.learners.empty') : __('ui.learners.no_match') }}</x-ui.card></li>
        @endforelse
    </ul>

    {{ $learners->links() }}
</div>
