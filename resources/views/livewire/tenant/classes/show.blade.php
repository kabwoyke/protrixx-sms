<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ $class->displayName() }}</h1>
            <p class="text-muted">{{ $class->academicYear->year }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('classes.index') }}" wire:navigate class="inline-flex min-h-11 items-center px-3 font-semibold text-primary-700 underline">{{ __('ui.roster.back') }}</a>
            @can('learners:manage')
                @if ($roster->where('status', 'active')->isNotEmpty())
                    <a href="{{ route('classes.id-cards', $class) }}" class="inline-flex min-h-11 items-center rounded-lg border border-edge px-4 font-semibold">{{ __('ui.learners.id_cards') }}</a>
                @endif
            @endcan
        </div>
    </div>

    @if ($outcome !== [])
        <x-ui.alert variant="info">
            @foreach ($outcome as $line)
                <p>{{ $line }}</p>
            @endforeach
        </x-ui.alert>
    @endif

    <section class="space-y-3" aria-labelledby="roster-h">
        <div class="flex items-center justify-between gap-3">
            <h2 id="roster-h" class="text-lg font-semibold">{{ __('ui.roster.learners') }} ({{ $roster->where('status', 'active')->count() }})</h2>
            @if ($canManage && $roster->isNotEmpty())
                <x-ui.button type="button" variant="secondary" wire:click="selectAll">{{ __('ui.roster.select_all') }}</x-ui.button>
            @endif
        </div>
        <x-ui.card>
            <ul class="divide-y divide-edge">
                @forelse ($roster as $row)
                    <li wire:key="row-{{ $row->id }}" class="flex flex-wrap items-center gap-3 py-2">
                        @if ($canManage && $row->status === 'active')
                            <input type="checkbox" value="{{ $row->learner_id }}" wire:model="selected" aria-label="{{ $row->learner->fullName() }}" class="size-5 rounded border-edge accent-primary-700">
                        @endif
                        <a href="{{ route('learners.show', $row->learner_id) }}" wire:navigate class="font-medium text-primary-700 underline">{{ $row->learner->fullName() }}</a>
                        <span class="text-sm text-muted">{{ $row->learner->admission_no }}</span>
                        @if ($row->status !== 'active')
                            <x-ui.badge variant="neutral">{{ __('ui.learners.status.'.$row->status) }}</x-ui.badge>
                        @endif
                    </li>
                @empty
                    <li class="py-2">{{ __('ui.roster.empty') }}</li>
                @endforelse
            </ul>
        </x-ui.card>
    </section>

    @if ($canManage)
        <x-ui.card>
            <form wire:submit="apply" wire:confirm="{{ __('ui.lifecycle.confirm') }}" class="grid gap-3 sm:grid-cols-2" novalidate>
                <div>
                    <label for="action" class="block text-sm font-semibold">{{ __('ui.lifecycle.action') }}</label>
                    <select id="action" wire:model.live="action" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        <option value="">{{ __('ui.lifecycle.choose_action') }}</option>
                        @foreach ($actions as $option)
                            <option value="{{ $option->value }}">{{ __('ui.lifecycle.actions.'.$option->value) }}</option>
                        @endforeach
                    </select>
                    @error('action') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    @error('selected') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                </div>
                @if ($chosen?->takesClass())
                    <div>
                        <label for="targetClassId" class="block text-sm font-semibold">{{ __('ui.lifecycle.target') }}</label>
                        <select id="targetClassId" wire:model="targetClassId" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                            <option value="">—</option>
                            @foreach ($classes as $option)
                                <option value="{{ $option->id }}">{{ $option->academicYear->year }} · {{ $option->displayName() }}</option>
                            @endforeach
                        </select>
                        @error('target') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    </div>
                @endif
                <x-ui.field name="effectiveOn" type="date" :label="__('ui.lifecycle.effective_on')" wire:model="effectiveOn" :error="$errors->first('effective_on')" />
                <x-ui.field name="note" :label="__('ui.lifecycle.note')" wire:model="note" :error="$errors->first('note')" />
                <div class="sm:col-span-2"><x-ui.button type="submit">{{ __('ui.lifecycle.apply') }}</x-ui.button></div>
            </form>
        </x-ui.card>

        <x-ui.card class="space-y-3">
            <h2 class="text-lg font-semibold">{{ __('ui.roster.add') }}</h2>
            <x-ui.field name="search" type="search" :label="__('ui.learners.search')" :hint="__('ui.roster.add_hint')" wire:model.live.debounce.300ms="search" />
            <form wire:submit="enrol" class="space-y-3">
                <ul class="max-h-72 space-y-1 overflow-y-auto">
                    @forelse ($unplaced as $learner)
                        <li wire:key="add-{{ $learner->id }}">
                            <label class="flex items-center gap-3"><input type="checkbox" value="{{ $learner->id }}" wire:model="adding" class="size-5 rounded border-edge accent-primary-700"> {{ $learner->fullName() }} <span class="text-sm text-muted">{{ $learner->admission_no }}</span></label>
                        </li>
                    @empty
                        <li class="text-muted">{{ __('ui.roster.add_empty') }}</li>
                    @endforelse
                </ul>
                @error('adding') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                @error('learners') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                <x-ui.button type="submit">{{ __('ui.roster.enrol_selected') }}</x-ui.button>
            </form>
        </x-ui.card>
    @endif
</div>
