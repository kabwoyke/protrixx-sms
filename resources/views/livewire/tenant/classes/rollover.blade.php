<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.rollover.title') }}</h1>
        <p class="text-muted">{{ __('ui.rollover.intro') }}</p>
    </div>

    @foreach (['to', 'classes', 'effective_on'] as $key)
        @error($key) <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror
    @endforeach

    @if ($result !== [])
        <x-ui.alert variant="info">{{ __('ui.rollover.done', $result) }}</x-ui.alert>
    @endif

    <x-ui.card class="grid gap-4 sm:grid-cols-3">
        @foreach (['from', 'to'] as $field)
            <div>
                <label for="{{ $field }}" class="block text-sm font-semibold">{{ __('ui.rollover.'.$field) }}</label>
                <select id="{{ $field }}" wire:model.live="{{ $field }}" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    <option value="">{{ __('ui.rollover.choose_year') }}</option>
                    @foreach ($years as $year)
                        <option value="{{ $year->id }}">{{ $year->year }}</option>
                    @endforeach
                </select>
            </div>
        @endforeach
        <x-ui.field name="effectiveOn" type="date" :label="__('ui.lifecycle.effective_on')" wire:model="effectiveOn" />
    </x-ui.card>

    <ul class="space-y-3">
        @forelse ($rows as $row)
            <li wire:key="class-{{ $row['class']->id }}">
                <x-ui.card class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold">{{ $row['class']->displayName() }} ({{ $counts[$row['class']->id] ?? 0 }})</p>
                            <p class="text-sm text-muted">
                                @if ($row['next'] === null)
                                    {{ __('ui.rollover.graduates') }}
                                @else
                                    {{ __('ui.rollover.moves_to', ['class' => trim($row['next']->name.' '.($row['class']->stream->name ?? ''))]) }}
                                    @unless ($row['promoteTo']) ({{ __('ui.rollover.not_created') }}) @endunless
                                @endif
                            </p>
                        </div>
                        <x-ui.button type="button" variant="secondary" wire:click="toggle('{{ $row['class']->id }}')" aria-expanded="{{ $openClass === $row['class']->id ? 'true' : 'false' }}">{{ __('ui.rollover.exceptions') }}</x-ui.button>
                    </div>
                    @if ($openClass === $row['class']->id)
                        <ul class="divide-y divide-edge">
                            @foreach ($learners as $enrolment)
                                <li wire:key="learner-{{ $enrolment->learner_id }}" class="flex flex-wrap items-center justify-between gap-3 py-2">
                                    <span>{{ $enrolment->learner->fullName() }} <span class="text-sm text-muted">{{ $enrolment->learner->admission_no }}</span></span>
                                    <select wire:model="exceptions.{{ $enrolment->learner_id }}" aria-label="{{ $enrolment->learner->fullName() }}" class="rounded-lg border border-edge bg-surface-raised px-3 py-2">
                                        <option value="">{{ $row['next'] === null ? __('ui.lifecycle.actions.graduate') : __('ui.lifecycle.actions.promote') }}</option>
                                        <option value="repeat">{{ __('ui.lifecycle.actions.repeat') }}</option>
                                        <option value="skip">{{ __('ui.rollover.leave') }}</option>
                                    </select>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ui.card>
            </li>
        @empty
            <li><x-ui.card>{{ __('ui.rollover.empty') }}</x-ui.card></li>
        @endforelse
    </ul>

    @if ($rows !== [])
        <div class="flex flex-wrap gap-3">
            @if ($missing && $canCreate)
                <x-ui.button type="button" variant="secondary" wire:click="createClasses">{{ __('ui.rollover.create_classes') }}</x-ui.button>
            @endif
            <x-ui.button type="button" wire:click="run" wire:confirm="{{ __('ui.rollover.confirm') }}" wire:loading.attr="disabled">{{ __('ui.rollover.run') }}</x-ui.button>
        </div>
    @endif
</div>
