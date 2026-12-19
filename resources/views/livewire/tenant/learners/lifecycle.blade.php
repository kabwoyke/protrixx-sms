<section class="space-y-3" aria-labelledby="life-h">
    <h2 id="life-h" class="text-lg font-semibold">{{ __('ui.lifecycle.title') }}</h2>

    <x-ui.card class="space-y-4">
        <p>
            <span class="text-sm text-muted">{{ __('ui.lifecycle.current') }}:</span>
            <span class="font-semibold">{{ $current ? $current->classGroup->displayName().', '.$current->classGroup->academicYear->year : __('ui.lifecycle.none') }}</span>
        </p>

        @if ($outcome !== '')
            <x-ui.alert variant="info">{{ $outcome }}</x-ui.alert>
        @endif

        @if ($canManage && $actions !== [])
            <form wire:submit="apply" class="grid gap-3 sm:grid-cols-2" novalidate>
                <div>
                    <label for="action" class="block text-sm font-semibold">{{ __('ui.lifecycle.action') }}</label>
                    <select id="action" wire:model.live="action" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        <option value="">{{ __('ui.lifecycle.choose_action') }}</option>
                        @foreach ($actions as $option)
                            <option value="{{ $option->value }}">{{ __('ui.lifecycle.actions.'.$option->value) }}</option>
                        @endforeach
                    </select>
                    @error('action') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                </div>
                @if ($selected?->takesClass())
                    <div>
                        <label for="targetClassId" class="block text-sm font-semibold">{{ __($selected->needsClass() ? 'ui.lifecycle.target' : 'ui.lifecycle.target_optional') }}</label>
                        <select id="targetClassId" wire:model="targetClassId" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                            <option value="">—</option>
                            @foreach ($classes as $class)
                                <option value="{{ $class->id }}">{{ $class->academicYear->year }} · {{ $class->displayName() }}</option>
                            @endforeach
                        </select>
                        @error('target') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                    </div>
                @endif
                <x-ui.field name="effectiveOn" type="date" :label="__('ui.lifecycle.effective_on')" wire:model="effectiveOn" :error="$errors->first('effective_on')" />
                <x-ui.field name="note" :label="__('ui.lifecycle.note')" wire:model="note" :error="$errors->first('note')" />
                <div class="sm:col-span-2"><x-ui.button type="submit">{{ __('ui.lifecycle.apply') }}</x-ui.button></div>
            </form>
        @endif

        <div>
            <h3 class="text-sm font-semibold">{{ __('ui.lifecycle.history') }}</h3>
            <ul class="mt-1.5 space-y-1 text-sm">
                @forelse ($history as $row)
                    <li wire:key="history-{{ $row->id }}">
                        <span class="text-muted">{{ $row->effective_on->format('d M Y') }}</span>
                        <span class="font-medium">{{ __('ui.lifecycle.recorded.'.$row->action) }}</span>
                        @if ($row->fromClass) · {{ $row->fromClass->displayName() }} ({{ $row->fromClass->academicYear->year }}) @endif
                        @if ($row->toClass) → {{ $row->toClass->displayName() }} ({{ $row->toClass->academicYear->year }}) @endif
                        @if ($row->note) · {{ $row->note }} @endif
                    </li>
                @empty
                    <li class="text-muted">{{ __('ui.lifecycle.no_history') }}</li>
                @endforelse
            </ul>
        </div>
    </x-ui.card>
</section>
