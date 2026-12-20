<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.calendar.title') }}</h1>
        <p class="text-muted">{{ __('ui.calendar.intro') }}</p>
    </div>
    @php $select = 'mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5'; @endphp

    @if ($years->isEmpty())
        <x-ui.card>{{ __('ui.calendar.no_year') }}</x-ui.card>
    @else
        <label class="block text-sm font-semibold">{{ __('ui.allocations.year') }}
            <select wire:model.live="year" class="{{ $select }}">
                @foreach ($years as $option)
                    <option value="{{ $option->id }}">{{ $option->year }}</option>
                @endforeach
            </select>
        </label>

        <x-ui.card>
            <ul class="divide-y divide-edge">
                @forelse ($entries as $entry)
                    <li wire:key="entry-{{ $entry['id'] ?? $entry['title'] }}" class="flex flex-wrap items-center justify-between gap-3 py-2">
                        <div>
                            <p class="font-semibold">{{ $entry['title'] }}</p>
                            <p class="text-sm text-muted">
                                {{ $entry['starts_on'] }}@if ($entry['ends_on'] !== $entry['starts_on']) – {{ $entry['ends_on'] }}@endif
                                · {{ __('ui.calendar.kinds.'.$entry['kind']) }}
                            </p>
                        </div>
                        @if ($canManage && $entry['id'])
                            <div class="flex gap-2">
                                <x-ui.button type="button" variant="secondary" wire:click="edit('{{ $entry['id'] }}')">{{ __('ui.learners.edit') }}</x-ui.button>
                                <x-ui.button type="button" variant="secondary" wire:click="delete('{{ $entry['id'] }}')" wire:confirm="{{ __('ui.calendar.confirm_delete') }}">{{ __('ui.timetable.remove') }}</x-ui.button>
                            </div>
                        @endif
                    </li>
                @empty
                    <li class="py-2 text-muted">{{ __('ui.calendar.empty') }}</li>
                @endforelse
            </ul>
        </x-ui.card>

        @if ($canManage)
            <x-ui.card>
                <form wire:submit="save" class="grid gap-3 sm:grid-cols-2" novalidate>
                    <p class="font-semibold sm:col-span-2">{{ $editingId ? __('ui.calendar.edit') : __('ui.calendar.add') }}</p>
                    <x-ui.field name="title" :label="__('ui.calendar.what')" wire:model="title" :error="$errors->first('title')" />
                    <label class="block text-sm font-semibold">{{ __('ui.calendar.kind') }}
                        <select wire:model="kind" class="{{ $select }}">
                            @foreach ($kinds as $option)
                                <option value="{{ $option->value }}">{{ __('ui.calendar.kinds.'.$option->value) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <x-ui.field name="startsOn" type="date" :label="__('ui.timetable.starts')" wire:model="startsOn" :error="$errors->first('starts_on')" />
                    <x-ui.field name="endsOn" type="date" :label="__('ui.calendar.ends_optional')" wire:model="endsOn" :error="$errors->first('ends_on')" />
                    <div class="flex gap-3 sm:col-span-2">
                        <x-ui.button type="submit">{{ __('ui.save') }}</x-ui.button>
                        @if ($editingId)
                            <x-ui.button type="button" variant="secondary" wire:click="cancel">{{ __('ui.cancel') }}</x-ui.button>
                        @endif
                    </div>
                </form>
            </x-ui.card>

            <x-ui.card class="space-y-3">
                <p class="font-semibold">{{ __('ui.calendar.import') }}</p>
                <p class="text-sm text-muted">{{ __('ui.calendar.import_help') }}</p>
                <a href="{{ route('calendar.template') }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.calendar.template') }}</a>
                <input type="file" accept=".csv" wire:model="file" aria-label="{{ __('ui.calendar.import') }}" class="block w-full">
                @error('file') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
                <div class="flex flex-wrap gap-3">
                    <x-ui.button type="button" variant="secondary" wire:click="check" wire:loading.attr="disabled">{{ __('ui.calendar.check') }}</x-ui.button>
                    @if (! $imported && collect($report)->contains('status', 'new'))
                        <x-ui.button type="button" wire:click="import" wire:loading.attr="disabled">{{ __('ui.calendar.add_new', ['count' => collect($report)->where('status', 'new')->count()]) }}</x-ui.button>
                    @endif
                </div>
                @if ($imported) <p role="status">{{ __('ui.calendar.imported', ['count' => collect($report)->where('status', 'new')->count()]) }}</p> @endif
                @if ($report !== [])
                    <ul class="divide-y divide-edge text-sm">
                        @foreach ($report as $row)
                            <li wire:key="report-{{ $row['row'] }}" class="py-1">
                                <span class="font-semibold">{{ __('ui.imports.row', ['number' => $row['row']]) }}</span>
                                {{ $row['title'] }} {{ $row['starts_on'] }} · {{ __('ui.calendar.row_status.'.$row['status']) }} {{ $row['error'] }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        @endif
    @endif
</div>
