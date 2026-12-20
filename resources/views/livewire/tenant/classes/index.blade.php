<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.classes.title') }}</h1>
        <p class="text-muted">{{ __('ui.classes.intro') }}</p>
        @can('lifecycle:manage')
            <a href="{{ route('classes.rollover') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.rollover.title') }}</a>
        @endcan
    </div>

    @if ($years->isEmpty())
        <x-ui.alert variant="info">{{ __('ui.classes.no_year') }}</x-ui.alert>
    @else
        <div>
            <label for="academicYearId" class="block text-sm font-semibold">{{ __('ui.classes.year') }}</label>
            <select id="academicYearId" wire:model.live="academicYearId" class="mt-1.5 block rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                @foreach ($years as $year)
                    <option value="{{ $year->id }}">{{ $year->year }}</option>
                @endforeach
            </select>
        </div>

        <ul class="space-y-3">
            @forelse ($classes as $class)
                <li wire:key="class-{{ $class->id }}">
                    <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold">
                                @if (in_array($class->id, $openable, true))
                                    <a href="{{ route('classes.show', $class) }}" wire:navigate class="text-primary-700 underline">{{ $class->displayName() }}</a>
                                @else
                                    {{ $class->displayName() }}
                                @endif
                            </p>
                            <p class="text-sm text-muted">{{ $class->classTeacher?->user?->name ?? __('ui.classes.no_teacher') }}</p>
                        </div>
                        @if ($canManage)
                            <select aria-label="{{ __('ui.classes.teacher') }}" wire:change="setTeacher('{{ $class->id }}', $event.target.value)" class="rounded-lg border border-edge bg-surface-raised px-3 py-2">
                                <option value="">{{ __('ui.classes.no_teacher') }}</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" @selected($class->class_teacher_membership_id === $teacher->id)>{{ $teacher->user->name }}</option>
                                @endforeach
                            </select>
                        @endif
                    </x-ui.card>
                </li>
            @empty
                <li><x-ui.card>{{ __('ui.classes.empty') }}</x-ui.card></li>
            @endforelse
        </ul>
    @endif

    @if ($canManage)
        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-semibold">{{ __('ui.classes.add_class') }}</h2>
            <form wire:submit="addClass" class="grid gap-3 sm:grid-cols-3">
                <div>
                    <label for="levelId" class="block text-sm font-semibold">{{ __('ui.classes.level') }}</label>
                    <select id="levelId" wire:model="levelId" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        <option value="">—</option>
                        @foreach ($levels as $level)
                            <option value="{{ $level->id }}">{{ $level->name }}</option>
                        @endforeach
                    </select>
                    @error('level_id') <p role="alert" class="mt-1.5 text-sm font-medium text-danger">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="streamId" class="block text-sm font-semibold">{{ __('ui.classes.stream') }}</label>
                    <select id="streamId" wire:model="streamId" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        <option value="">{{ __('ui.classes.no_stream') }}</option>
                        @foreach ($streams as $stream)
                            <option value="{{ $stream->id }}">{{ $stream->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end"><x-ui.button type="submit">{{ __('ui.classes.add_class') }}</x-ui.button></div>
            </form>
        </x-ui.card>

        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-semibold">{{ __('ui.classes.add_stream') }}</h2>
            <form wire:submit="addStream" class="flex flex-wrap items-end gap-3">
                <x-ui.field name="streamName" :label="__('ui.classes.stream_name')" wire:model="streamName" :error="$errors->first('name')" />
                <x-ui.button type="submit">{{ __('ui.save') }}</x-ui.button>
            </form>
            <x-ui.button type="button" variant="secondary" wire:click="addLegacyForms">{{ __('ui.classes.add_legacy') }}</x-ui.button>
        </x-ui.card>
    @endif
</div>
