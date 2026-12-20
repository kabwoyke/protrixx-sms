<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.allocations.title') }}</h1>
        <p class="text-muted">{{ __('ui.allocations.intro') }}</p>
    </div>

    <div class="flex flex-wrap gap-2">
        <x-ui.button type="button" :variant="$view === 'workload' ? 'secondary' : 'primary'" wire:click="$set('view', 'class')">{{ __('ui.allocations.by_class') }}</x-ui.button>
        <x-ui.button type="button" :variant="$view === 'workload' ? 'primary' : 'secondary'" wire:click="$set('view', 'workload')">{{ __('ui.allocations.workload') }}</x-ui.button>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="year" class="block text-sm font-semibold">{{ __('ui.allocations.year') }}</label>
            <select id="year" wire:model.live="year" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                @foreach ($years as $option)
                    <option value="{{ $option->id }}">{{ $option->year }}</option>
                @endforeach
            </select>
        </div>
        @if ($view !== 'workload')
            <div>
                <label for="class" class="block text-sm font-semibold">{{ __('ui.allocations.class') }}</label>
                <select id="class" wire:model.live="class" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    <option value="">{{ __('ui.pathways.choose') }}</option>
                    @foreach ($classes as $option)
                        <option value="{{ $option->id }}">{{ $option->displayName() }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </div>

    @if ($view === 'workload')
        <ul class="space-y-3">
            @forelse ($workload as $teacher)
                <li wire:key="load-{{ $loop->index }}">
                    <x-ui.card class="space-y-2">
                        <p class="font-semibold">
                            {{ $teacher['name'] }} · {{ __('ui.allocations.lessons_total', ['count' => $teacher['lessons']]) }}
                            @unless ($teacher['available']) <x-ui.badge variant="neutral">{{ __('ui.allocations.unavailable') }}</x-ui.badge> @endunless
                        </p>
                        <ul class="text-sm text-muted">
                            @foreach ($teacher['allocations'] as $allocation)
                                <li>{{ $allocation->classGroup->displayName() }} · {{ $allocation->subject->name }} · {{ $allocation->lessons_per_week }}</li>
                            @endforeach
                        </ul>
                    </x-ui.card>
                </li>
            @empty
                <li><x-ui.card>{{ __('ui.allocations.no_teachers') }}</x-ui.card></li>
            @endforelse
        </ul>
    @elseif ($selected === null)
        <x-ui.card>{{ $classes->isEmpty() ? __('ui.allocations.no_classes') : __('ui.allocations.pick_class') }}</x-ui.card>
    @elseif ($subjects->isEmpty())
        <x-ui.card>{{ __('ui.allocations.no_subjects') }}</x-ui.card>
    @else
        <form wire:submit="save" class="space-y-3" novalidate>
            <p class="text-sm text-muted">{{ __('ui.allocations.help') }}</p>
            @foreach ($subjects as $subject)
                <x-ui.card wire:key="row-{{ $selected->id }}-{{ $subject->id }}">
                    <fieldset class="grid gap-3 sm:grid-cols-[1fr_auto_1fr]" @disabled(! $canManage)>
                        <legend class="mb-2 font-semibold">{{ $subject->name }}</legend>
                        <label class="text-sm">{{ __('ui.allocations.teacher') }}
                            <select wire:model="rows.{{ $subject->id }}.teacher" class="mt-1 block w-full rounded-lg border border-edge bg-surface-raised px-3 py-2.5">
                                <option value="">{{ __('ui.allocations.no_teacher') }}</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}">{{ $teacher->user->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-sm">{{ __('ui.allocations.lessons') }}
                            <input type="number" min="0" max="60" inputmode="numeric" wire:model="rows.{{ $subject->id }}.lessons" class="mt-1 block w-28 rounded-lg border border-edge bg-surface-raised px-3 py-2.5">
                        </label>
                        <label class="text-sm">{{ __('ui.allocations.block') }}
                            <input type="text" maxlength="40" wire:model="rows.{{ $subject->id }}.block" class="mt-1 block w-full rounded-lg border border-edge bg-surface-raised px-3 py-2.5">
                        </label>
                    </fieldset>
                    @foreach (['lessons', 'teacher', 'block'] as $field)
                        @error('rows.'.$subject->id.'.'.$field) <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    @endforeach
                </x-ui.card>
            @endforeach
            @if ($canManage)
                <x-ui.button type="submit">{{ __('ui.save') }}</x-ui.button>
            @endif
            @if ($saved) <p role="status" class="text-sm">{{ __('ui.pathways.saved') }}</p> @endif
        </form>
    @endif
</div>
