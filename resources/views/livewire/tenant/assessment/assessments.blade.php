<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <h1 class="text-2xl font-bold">{{ __('ui.assessments.title') }}</h1>
        <p class="text-muted">{{ __('ui.assessments.intro') }}</p>
        <a href="{{ route('ratings.index') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.ratings.title') }}</a>
        @can('assessments:manage')
            <a href="{{ route('national-results.index') }}" wire:navigate class="ml-4 inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.national.title') }}</a>
            <a href="{{ route('exams.index') }}" wire:navigate class="ml-4 inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.exams.title') }}</a>
            <a href="{{ route('archive.index') }}" wire:navigate class="ml-4 inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.archive.title') }}</a>
        @endcan
    </div>

    @if ($allocations->isEmpty())
        <x-ui.card>{{ __('ui.assessments.no_subjects') }}</x-ui.card>
    @else
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                    <label for="allocation" class="block text-sm font-semibold">{{ __('ui.assessments.subject') }}</label>
                    <select id="allocation" wire:model.live="allocation" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        @foreach ($allocations as $option)
                            <option value="{{ $option->id }}">{{ $option->classGroup->displayName() }} ({{ $option->classGroup->academicYear->year }}) · {{ $option->subject->name }}</option>
                        @endforeach
                    </select>
                </div>
            <div>
                    <label for="term" class="block text-sm font-semibold">{{ __('ui.assessments.term') }}</label>
                    <select id="term" wire:model.live="term" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        @foreach ($terms as $option)
                            <option value="{{ $option->id }}">{{ __('ui.assessments.term_number', ['number' => $option->number]) }}</option>
                        @endforeach
                    </select>
                    @error('term_id') <p class="mt-1 text-sm font-semibold">{{ $message }}</p> @enderror
                </div>
        </div>

        @if ($errors->has('status') || $errors->has('reason'))
            <p role="alert" class="font-semibold text-danger">{{ $errors->first('status') ?: $errors->first('reason') }}</p>
        @endif

        <ul class="space-y-3">
            @forelse ($assessments as $assessment)
                <li wire:key="assessment-{{ $assessment->id }}">
                    <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold">{{ $assessment->title }}</p>
                            <p class="text-sm text-muted">
                                {{ __('ui.assessments.types.'.$assessment->type->value) }} ·
                                {{ $assessment->out_of ? __('ui.assessments.out_of_n', ['number' => $assessment->out_of]) : __('ui.assessments.by_level') }} ·
                                {{ $assessment->scheme->name }} ({{ __('ui.grading.version', ['number' => $assessment->scheme->version]) }})
                                @if ($assessment->subStrand) · {{ $assessment->subStrand->name }} @endif
                                @if ($assessment->exam_id) · <a href="{{ route('exams.results', $assessment->exam_id) }}" wire:navigate class="font-semibold text-primary-700 underline">{{ __('ui.exams.results') }}</a> @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge variant="neutral">{{ __('ui.assessments.statuses.'.$assessment->status->value) }}</x-ui.badge>
                            {{-- A full page load, so the grid's own script is there when Alpine starts. --}}
                            <a href="{{ route('assessments.marks', $assessment->id) }}" class="inline-flex min-h-11 items-center px-1 font-semibold text-primary-700 underline">{{ __('ui.assessments.marks') }}</a>
                            @if ($assessment->status->value === 'draft')
                                <x-ui.button type="button" wire:click="submit('{{ $assessment->id }}')" wire:confirm="{{ __('ui.assessments.submit_warning') }}">{{ __('ui.assessments.submit') }}</x-ui.button>
                                <x-ui.button type="button" variant="secondary" wire:click="delete('{{ $assessment->id }}')" wire:confirm="{{ __('ui.assessments.delete_warning') }}">{{ __('ui.assessments.delete') }}</x-ui.button>
                            @elseif ($canManage)
                                @if ($assessment->status->value === 'submitted')
                                    <x-ui.button type="button" wire:click="lock('{{ $assessment->id }}')">{{ __('ui.assessments.lock') }}</x-ui.button>
                                @endif
                                <label class="sr-only" for="reason-{{ $assessment->id }}">{{ __('ui.assessments.reason') }}</label>
                                <input type="text" id="reason-{{ $assessment->id }}" wire:model="reasons.{{ $assessment->id }}" placeholder="{{ __('ui.assessments.reason') }}" class="rounded-lg border border-edge bg-surface-raised px-3 py-2">
                                <x-ui.button type="button" variant="secondary" wire:click="unlock('{{ $assessment->id }}')">{{ __('ui.assessments.unlock') }}</x-ui.button>
                            @endif
                        </div>
                    </x-ui.card>
                </li>
            @empty
                <li><x-ui.card>{{ __('ui.assessments.empty') }}</x-ui.card></li>
            @endforelse
        </ul>

        @if ($schemes->isEmpty())
            <x-ui.card>{{ __('ui.assessments.no_scheme') }}</x-ui.card>
        @else
            <x-ui.card>
                <form wire:submit="create" class="grid gap-4 sm:grid-cols-2" novalidate>
                    <p class="font-semibold sm:col-span-2">{{ __('ui.assessments.new') }}</p>
                    <div>
                    <label for="type" class="block text-sm font-semibold">{{ __('ui.assessments.type') }}</label>
                    <select id="type" wire:model.live="type" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        @foreach ($types as $option)
                            <option value="{{ $option->value }}">{{ __('ui.assessments.types.'.$option->value) }}</option>
                        @endforeach
                    </select>
                    @error('type') <p class="mt-1 text-sm font-semibold">{{ $message }}</p> @enderror
                </div>
                    <x-ui.field name="title" :label="__('ui.assessments.name')" wire:model="title" :error="$errors->first('title')" />
                    <div>
                    <label for="scheme" class="block text-sm font-semibold">{{ __('ui.assessments.scheme') }}</label>
                    <select id="scheme" wire:model="scheme" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        <option value="">{{ __('ui.assessments.choose') }}</option>
                        @foreach ($schemes as $option)
                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                        @endforeach
                    </select>
                    @error('grading_scheme_id') <p class="mt-1 text-sm font-semibold">{{ $message }}</p> @enderror
                </div>
                    @if (in_array($type, ['formative', 'portfolio'], true))
                        <p class="self-end text-sm text-muted">{{ __('ui.assessments.level_only') }}</p>
                    @else
                        <x-ui.field name="outOf" type="number" :label="__('ui.assessments.out_of')" :hint="__('ui.assessments.out_of_hint')" wire:model="outOf" :error="$errors->first('out_of')" />
                    @endif
                    @if ($type === 'formative' && $subStrands->isNotEmpty())
                        <div>
                    <label for="subStrand" class="block text-sm font-semibold">{{ __('ui.assessments.sub_strand') }}</label>
                    <select id="subStrand" wire:model="subStrand" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        <option value="">{{ __('ui.assessments.choose') }}</option>
                        @foreach ($subStrands as $option)
                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                        @endforeach
                    </select>
                    @error('sub_strand_id') <p class="mt-1 text-sm font-semibold">{{ $message }}</p> @enderror
                </div>
                    @endif
                    <div class="sm:col-span-2"><x-ui.button type="submit">{{ __('ui.assessments.create') }}</x-ui.button></div>
                </form>
            </x-ui.card>
        @endif
    @endif
</div>
