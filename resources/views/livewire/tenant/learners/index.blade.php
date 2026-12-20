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

    <div class="grid gap-3 sm:grid-cols-4">
        <div>
            <label for="status" class="block text-sm font-semibold">{{ __('ui.learners.status_label') }}</label>
            <select id="status" wire:model.live="status" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                <option value="">{{ __('ui.learners.all') }}</option>
                @foreach (['active', 'withdrawn', 'transferred', 'graduated'] as $option)
                    <option value="{{ $option }}">{{ __('ui.learners.status.'.$option) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="level" class="block text-sm font-semibold">{{ __('ui.classes.level') }}</label>
            <select id="level" wire:model.live="level" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                <option value="">{{ __('ui.learners.all') }}</option>
                @foreach ($levels as $option)
                    <option value="{{ $option->id }}">{{ $option->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="class" class="block text-sm font-semibold">{{ __('ui.learners.class') }}</label>
            <select id="class" wire:model.live="class" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                <option value="">{{ __('ui.learners.all') }}</option>
                @foreach ($classes as $option)
                    <option value="{{ $option->id }}">{{ $option->displayName() }}, {{ $option->academicYear->year }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="gender" class="block text-sm font-semibold">{{ __('ui.learners.gender') }}</label>
            <select id="gender" wire:model.live="gender" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                <option value="">{{ __('ui.learners.all') }}</option>
                @foreach (['female', 'male'] as $option)
                    <option value="{{ $option }}">{{ __('ui.learners.genders.'.$option) }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="space-y-3">
        @if ($views->isNotEmpty())
            <ul class="flex flex-wrap gap-2" aria-label="{{ __('ui.learners.saved_views') }}">
                @foreach ($views as $view)
                    <li wire:key="view-{{ $view->id }}" class="flex items-center gap-1 rounded-lg border border-edge">
                        <button type="button" wire:click="applyView('{{ $view->id }}')" class="min-h-11 px-3 font-semibold text-primary-700">{{ $view->name }}</button>
                        <button type="button" wire:click="deleteView('{{ $view->id }}')" wire:confirm="{{ __('ui.learners.confirm_delete_view') }}" aria-label="{{ __('ui.learners.delete_view', ['name' => $view->name]) }}" class="min-h-11 px-3 text-muted">&times;</button>
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($filtered)
            <form wire:submit="saveView" class="flex flex-wrap items-end gap-3">
                <x-ui.field name="viewName" :label="__('ui.learners.view_name')" wire:model="viewName" :error="$errors->first('name')" />
                <x-ui.button type="submit" variant="secondary">{{ __('ui.learners.save_view') }}</x-ui.button>
                <x-ui.button type="button" variant="secondary" wire:click="clearFilters">{{ __('ui.learners.clear_filters') }}</x-ui.button>
            </form>
        @endif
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
            <li><x-ui.card>{{ $filtered ? __('ui.learners.no_match') : __('ui.learners.empty') }}</x-ui.card></li>
        @endforelse
    </ul>

    {{ $learners->links() }}
</div>
