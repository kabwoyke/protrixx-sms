<div>
    @if ($band !== null || $history->isNotEmpty())
        <section class="space-y-3" aria-labelledby="subjects-h">
            <h2 id="subjects-h" class="text-lg font-semibold">{{ __('ui.selections.title') }}</h2>
            <x-ui.card class="space-y-4">
                <ul class="divide-y divide-edge">
                    @forelse ($history as $choice)
                        <li wire:key="choice-{{ $choice->id }}" class="space-y-1 py-2">
                            <p class="font-semibold">
                                {{ $choice->combination?->name ?? $choice->subjects->pluck('name')->join(', ') }}
                                @if ($choice->ended_on === null) <x-ui.badge variant="neutral">{{ __('ui.selections.current') }}</x-ui.badge> @endif
                            </p>
                            @if ($choice->combination) <p class="text-sm">{{ $choice->subjects->pluck('name')->join(', ') }}</p> @endif
                            <p class="text-sm text-muted">
                                {{ __('ui.selections.from', ['date' => $choice->chosen_on->toDateString()]) }}
                                @if ($choice->ended_on) {{ __('ui.selections.to', ['date' => $choice->ended_on->toDateString()]) }} @endif
                                @if ($choice->reason) · {{ $choice->reason }} @endif
                            </p>
                        </li>
                    @empty
                        <li class="py-2 text-muted">{{ __('ui.selections.none') }}</li>
                    @endforelse
                </ul>

                @if ($canManage && $band !== null)
                    <form wire:submit="save" class="space-y-4" novalidate>
                        @if ($band === 'senior')
                            <div>
                                <label for="combination" class="block text-sm font-semibold">{{ __('ui.selections.combination') }}</label>
                                <select id="combination" wire:model="combinationId" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                                    <option value="">{{ __('ui.pathways.choose') }}</option>
                                    @foreach ($combinations as $combination)
                                        <option value="{{ $combination->id }}">{{ $combination->name }} ({{ __('ui.admissions.pathways.'.$combination->pathway) }})</option>
                                    @endforeach
                                </select>
                                @error('combination_id') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                            </div>
                        @else
                            @foreach ($groups as $group => $subjects)
                                <fieldset class="grid gap-1 sm:grid-cols-2" wire:key="group-{{ $loop->index }}">
                                    <legend class="text-sm font-semibold">{{ $group === '' ? __('ui.selections.other') : $group }}</legend>
                                    @foreach ($subjects as $subject)
                                        <label class="flex min-h-11 items-center gap-3" wire:key="choose-{{ $subject->id }}">
                                            <input type="checkbox" value="{{ $subject->id }}" wire:model="subjectIds" class="size-5">
                                            <span>{{ $subject->name }}</span>
                                        </label>
                                    @endforeach
                                </fieldset>
                            @endforeach
                            @error('subject_ids') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                        @endif
                        <x-ui.field name="chosenOn" type="date" :label="__('ui.selections.date')" wire:model="chosenOn" :error="$errors->first('chosen_on')" />
                        <x-ui.field name="reason" :label="__('ui.selections.reason')" wire:model="reason" :error="$errors->first('reason')" />
                        <x-ui.button type="submit">{{ __('ui.selections.save') }}</x-ui.button>
                    </form>
                @endif
            </x-ui.card>
        </section>
    @endif
</div>
