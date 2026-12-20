<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <h1 class="text-2xl font-bold">{{ __('ui.timetable.setup') }}</h1>
        <a href="{{ route('timetable.index') }}" wire:navigate class="inline-flex min-h-11 items-center px-3 font-semibold text-primary-700 underline">{{ __('ui.timetable.title') }}</a>
    </div>
    @php $select = 'mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5'; @endphp

    <x-ui.card class="space-y-3">
        <form wire:submit="saveDays" class="flex flex-wrap items-end gap-3" novalidate>
            <x-ui.field name="days" type="number" min="1" max="7" :label="__('ui.timetable.days_taught')" wire:model="days" :error="$errors->first('value')" />
            <x-ui.button type="submit" variant="secondary">{{ __('ui.save') }}</x-ui.button>
        </form>
    </x-ui.card>

    <section class="space-y-3" aria-labelledby="periods-h">
        <h2 id="periods-h" class="text-lg font-semibold">{{ __('ui.timetable.periods') }}</h2>
        <x-ui.card class="space-y-4">
            <label class="block text-sm font-semibold">{{ __('ui.timetable.term_label') }}
                <select wire:model.live="term" class="{{ $select }}">
                    @foreach ($terms as $option)
                        <option value="{{ $option->id }}">{{ __('ui.timetable.term', ['number' => $option->number, 'year' => $option->academicYear->year]) }}</option>
                    @endforeach
                </select>
            </label>
            @error('periods') <p role="alert" class="text-sm font-medium text-danger">{{ $message }}</p> @enderror
            <ul class="divide-y divide-edge">
                @forelse ($periods as $period)
                    <li wire:key="period-{{ $period->id }}" class="flex items-center justify-between gap-3 py-2">
                        <span>{{ $period->name }} · {{ $period->hours() }} @if ($period->is_break) <x-ui.badge variant="neutral">{{ __('ui.timetable.break') }}</x-ui.badge> @endif</span>
                        <x-ui.button type="button" variant="secondary" wire:click="deletePeriod('{{ $period->id }}')">{{ __('ui.timetable.remove') }}</x-ui.button>
                    </li>
                @empty
                    <li class="py-2 text-muted">{{ __('ui.timetable.no_periods') }}</li>
                @endforelse
            </ul>
            @if ($periods->isEmpty() && $terms->count() > 1)
                <div class="flex flex-wrap items-end gap-3">
                    <label class="block text-sm font-semibold">{{ __('ui.timetable.copy_from') }}
                        <select wire:model="copyFrom" class="{{ $select }}">
                            <option value="">{{ __('ui.pathways.choose') }}</option>
                            @foreach ($terms->where('id', '!=', $term) as $option)
                                <option value="{{ $option->id }}">{{ __('ui.timetable.term', ['number' => $option->number, 'year' => $option->academicYear->year]) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <x-ui.button type="button" variant="secondary" wire:click="copy">{{ __('ui.timetable.copy') }}</x-ui.button>
                </div>
            @endif
            @if ($term !== '')
                <form wire:submit="addPeriod" class="grid gap-3 sm:grid-cols-3" novalidate>
                    <x-ui.field name="name" :label="__('ui.subjects.name')" wire:model="name" :error="$errors->first('name')" />
                    <x-ui.field name="startsAt" type="time" :label="__('ui.timetable.starts')" wire:model="startsAt" :error="$errors->first('starts_at')" />
                    <x-ui.field name="endsAt" type="time" :label="__('ui.timetable.ends')" wire:model="endsAt" :error="$errors->first('ends_at')" />
                    <label class="flex min-h-11 items-center gap-3"><input type="checkbox" wire:model="isBreak" class="size-5"> {{ __('ui.timetable.break') }}</label>
                    <div class="sm:col-span-3"><x-ui.button type="submit">{{ __('ui.timetable.add_period') }}</x-ui.button></div>
                </form>
            @endif
        </x-ui.card>
    </section>

    <section class="space-y-3" aria-labelledby="rooms-h">
        <h2 id="rooms-h" class="text-lg font-semibold">{{ __('ui.timetable.rooms') }}</h2>
        <x-ui.card class="space-y-4">
            <ul class="divide-y divide-edge">
                @foreach ($rooms as $room)
                    <li wire:key="room-{{ $room->id }}" class="flex items-center justify-between gap-3 py-2">
                        <span>{{ $room->name }} @unless ($room->is_active) <x-ui.badge variant="neutral">{{ __('ui.subjects.off') }}</x-ui.badge> @endunless</span>
                        <x-ui.button type="button" variant="secondary" wire:click="setRoomActive('{{ $room->id }}', {{ $room->is_active ? 'false' : 'true' }})">{{ $room->is_active ? __('ui.subjects.switch_off') : __('ui.subjects.switch_on') }}</x-ui.button>
                    </li>
                @endforeach
            </ul>
            <form wire:submit="addRoom" class="flex flex-wrap items-end gap-3" novalidate>
                <x-ui.field name="roomName" :label="__('ui.timetable.room')" wire:model="roomName" :error="$errors->first('room')" />
                <x-ui.button type="submit">{{ __('ui.timetable.add_room') }}</x-ui.button>
            </form>
        </x-ui.card>
    </section>
</div>
