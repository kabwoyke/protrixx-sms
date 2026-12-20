<div class="mx-auto w-full max-w-6xl space-y-6" x-data="{
    picked: null,
    pick(type, id) { this.picked = this.picked?.id === id ? null : { type, id }; },
    put(day, period) {
        if (! this.picked) return;
        if (this.picked.type === 'lesson') { $wire.move(this.picked.id, day, period); this.picked = null; }
        else { $wire.place(this.picked.id, day, period); }
    },
}">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="space-y-1">
            <h1 class="text-2xl font-bold">{{ __('ui.timetable.title') }}</h1>
            <p class="text-muted">{{ __('ui.timetable.intro') }}</p>
        </div>
        @if ($canManage)
            <a href="{{ route('timetable.setup') }}" wire:navigate class="inline-flex min-h-11 items-center px-3 font-semibold text-primary-700 underline">{{ __('ui.timetable.setup') }}</a>
        @endif
    </div>

    @php $select = 'mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5'; @endphp
    <div class="grid gap-4 sm:grid-cols-3">
        <label class="block text-sm font-semibold">{{ __('ui.timetable.term_label') }}
            <select wire:model.live="term" class="{{ $select }}">
                @foreach ($terms as $option)
                    <option value="{{ $option->id }}">{{ __('ui.timetable.term', ['number' => $option->number, 'year' => $option->academicYear->year]) }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-sm font-semibold">{{ __('ui.allocations.class') }}
            <select wire:model.live="class" class="{{ $select }}">
                <option value="">{{ __('ui.pathways.choose') }}</option>
                @foreach ($classes as $option)
                    <option value="{{ $option->id }}">{{ $option->displayName() }}</option>
                @endforeach
            </select>
        </label>
        @if ($canManage)
            <label class="block text-sm font-semibold">{{ __('ui.timetable.room_for_new') }}
                <select wire:model="room" class="{{ $select }}">
                    <option value="">{{ __('ui.timetable.no_room') }}</option>
                    @foreach ($rooms->where('is_active', true) as $option)
                        <option value="{{ $option->id }}">{{ $option->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    </div>

    @error('timetable') <x-ui.alert variant="danger">{{ $message }}</x-ui.alert> @enderror

    @if ($selected === null)
        <x-ui.card>{{ __('ui.allocations.pick_class') }}</x-ui.card>
    @elseif ($grid['periods']->isEmpty())
        <x-ui.card>{{ __('ui.timetable.no_periods') }}</x-ui.card>
    @else
        @if ($canManage)
            <x-ui.card class="space-y-2">
                <p class="text-sm text-muted">{{ __('ui.timetable.how') }}</p>
                <ul class="flex flex-wrap gap-2">
                    @forelse ($allocations as $allocation)
                        <li wire:key="allocation-{{ $allocation->id }}">
                            <button type="button" draggable="true"
                                x-on:dragstart="picked = { type: 'allocation', id: '{{ $allocation->id }}' }; $event.dataTransfer.setData('text/plain', '')"
                                x-on:click="pick('allocation', '{{ $allocation->id }}')"
                                x-bind:aria-pressed="(picked?.id === '{{ $allocation->id }}').toString()"
                                class="min-h-11 cursor-grab rounded-lg border border-edge px-3 py-1 text-left text-sm aria-pressed:border-primary-700 aria-pressed:ring-2 aria-pressed:ring-primary-700">
                                <span class="font-semibold">{{ $allocation->subject->name }}</span>
                                <span class="block text-muted">{{ $allocation->teacher?->user?->name ?? __('ui.allocations.no_teacher') }} · {{ __('ui.timetable.placed', ['placed' => $placed->get($allocation->id, 0), 'of' => $allocation->lessons_per_week]) }}</span>
                            </button>
                        </li>
                    @empty
                        <li class="text-muted">{{ __('ui.timetable.no_allocations') }}</li>
                    @endforelse
                </ul>
            </x-ui.card>
        @endif

        <x-ui.card class="overflow-x-auto">
            <table class="w-full min-w-[40rem] table-fixed border-collapse text-sm">
                <thead>
                    <tr>
                        <th scope="col" class="w-28 border border-edge p-2 text-left">{{ __('ui.timetable.period') }}</th>
                        @foreach ($grid['days'] as $day)
                            <th scope="col" class="border border-edge p-2 text-left">{{ __('ui.timetable.days.'.$day) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($grid['periods'] as $period)
                        <tr wire:key="period-{{ $period->id }}">
                            <th scope="row" class="border border-edge p-2 text-left align-top">{{ $period->name }}<span class="block font-normal text-muted">{{ $period->hours() }}</span></th>
                            @if ($period->is_break)
                                <td colspan="{{ count($grid['days']) }}" class="border border-edge p-2 text-center text-muted">{{ $period->name }}</td>
                            @else
                                @foreach ($grid['days'] as $day)
                                    <td class="space-y-1 border border-edge p-1 align-top" wire:key="cell-{{ $period->id }}-{{ $day }}"
                                        @if ($canManage) x-on:dragover.prevent x-on:drop.prevent="put({{ $day }}, '{{ $period->id }}')" @endif>
                                        @foreach ($grid['lessons']->get($day.':'.$period->id, []) as $lesson)
                                            <div wire:key="lesson-{{ $lesson->id }}" class="rounded-lg border border-edge p-1"
                                                @if ($canManage) draggable="true" x-on:dragstart="picked = { type: 'lesson', id: '{{ $lesson->id }}' }; $event.dataTransfer.setData('text/plain', '')" @endif>
                                                <p class="font-semibold">{{ $lesson->allocation->subject->name }}</p>
                                                <p class="text-muted">{{ $lesson->teacher?->user?->name }}</p>
                                                @if ($canManage)
                                                    <select aria-label="{{ __('ui.timetable.room') }}" wire:change="changeRoom('{{ $lesson->id }}', $event.target.value)" class="w-full rounded border border-edge bg-surface-raised p-1">
                                                        <option value="">{{ __('ui.timetable.no_room') }}</option>
                                                        @foreach ($rooms as $option)
                                                            @if ($option->is_active || $option->id === $lesson->room_id)
                                                                <option value="{{ $option->id }}" @selected($option->id === $lesson->room_id)>{{ $option->name }}</option>
                                                            @endif
                                                        @endforeach
                                                    </select>
                                                    <div class="flex gap-2">
                                                        <button type="button" x-on:click="pick('lesson', '{{ $lesson->id }}')" class="min-h-11 text-primary-700 underline">{{ __('ui.timetable.move') }}</button>
                                                        <button type="button" wire:click="remove('{{ $lesson->id }}')" class="min-h-11 text-danger underline">{{ __('ui.timetable.remove') }}</button>
                                                    </div>
                                                @else
                                                    <p class="text-muted">{{ $lesson->room?->name }}</p>
                                                @endif
                                            </div>
                                        @endforeach
                                        @if ($canManage)
                                            <button type="button" x-show="picked" x-cloak x-on:click="put({{ $day }}, '{{ $period->id }}')"
                                                class="min-h-11 w-full rounded-lg border border-dashed border-edge text-primary-700">
                                                {{ __('ui.timetable.place_here') }}<span class="sr-only"> {{ __('ui.timetable.days.'.$day) }}, {{ $period->name }}</span>
                                            </button>
                                        @endif
                                    </td>
                                @endforeach
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ui.card>
    @endif

    @if ($selectedTerm)
        <x-ui.card class="space-y-2">
            <h2 class="font-semibold">{{ __('ui.timetable.print') }}</h2>
            @if ($selected)
                <a href="{{ route('timetable.print.class', [$selectedTerm, $selected]) }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.timetable.print_class', ['name' => $selected->displayName()]) }}</a>
            @endif
            <details>
                <summary class="min-h-11 cursor-pointer">{{ __('ui.timetable.print_teacher') }}</summary>
                <ul>
                    @foreach ($teachers as $teacher)
                        <li><a href="{{ route('timetable.print.teacher', [$selectedTerm, $teacher]) }}" class="inline-flex min-h-11 items-center text-primary-700 underline">{{ $teacher->user->name }}</a></li>
                    @endforeach
                </ul>
            </details>
            <details>
                <summary class="min-h-11 cursor-pointer">{{ __('ui.timetable.print_room') }}</summary>
                <ul>
                    @foreach ($rooms as $option)
                        <li><a href="{{ route('timetable.print.room', [$selectedTerm, $option]) }}" class="inline-flex min-h-11 items-center text-primary-700 underline">{{ $option->name }}</a></li>
                    @endforeach
                </ul>
            </details>
        </x-ui.card>
    @endif
</div>
