<div class="mx-auto w-full max-w-4xl space-y-6">
    <div class="space-y-1">
        <a href="{{ route('assessments.index') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.assessments.title') }}</a>
        <h1 class="text-2xl font-bold">{{ __('ui.exams.title') }}</h1>
        <p class="text-muted">{{ __('ui.exams.intro') }}</p>
    </div>

    <ul class="space-y-3">
        @forelse ($exams as $exam)
            <li wire:key="exam-{{ $exam->id }}">
                <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ $exam->name }}</p>
                        <p class="text-sm text-muted">{{ __('ui.exams.kinds.'.$exam->kind->value) }} · {{ __('ui.exams.term_form', ['form' => $exam->level->name, 'term' => $exam->term->number, 'year' => $exam->term->academicYear->year]) }}</p>
                    </div>
                    <div class="flex gap-4">
                        <a href="{{ route('exams.show', $exam->id) }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.exams.setup') }}</a>
                        <a href="{{ route('exams.results', $exam->id) }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.exams.results') }}</a>
                    </div>
                </x-ui.card>
            </li>
        @empty
            <li><x-ui.card>{{ __('ui.exams.empty') }}</x-ui.card></li>
        @endforelse
    </ul>

    <x-ui.card>
        @if ($levels->isEmpty())
            <p>{{ __('ui.exams.no_forms') }}</p>
        @elseif ($schemes->isEmpty())
            <p>{{ __('ui.exams.no_scheme') }} <a href="{{ route('grading.index') }}" wire:navigate class="font-semibold text-primary-700 underline">{{ __('ui.grading.title') }}</a></p>
        @else
            <form wire:submit="create" class="grid gap-4 sm:grid-cols-2" novalidate>
                <p class="font-semibold sm:col-span-2">{{ __('ui.exams.new') }}</p>
                <div>
                    <label for="term" class="block text-sm font-semibold">{{ __('ui.exams.term') }}</label>
                    <select id="term" wire:model="term" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        @foreach ($terms as $option)
                            <option value="{{ $option->id }}">{{ $option->academicYear->year }} · {{ __('ui.assessments.term_number', ['number' => $option->number]) }}</option>
                        @endforeach
                    </select>
                    @error('term_id') <p class="mt-1 text-sm font-semibold">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="level" class="block text-sm font-semibold">{{ __('ui.exams.form') }}</label>
                    <select id="level" wire:model="level" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        @foreach ($levels as $option)
                            <option value="{{ $option->id }}">{{ $option->name }}</option>
                        @endforeach
                    </select>
                    @error('level_id') <p class="mt-1 text-sm font-semibold">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="kind" class="block text-sm font-semibold">{{ __('ui.exams.kind') }}</label>
                    <select id="kind" wire:model="kind" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        @foreach ($kinds as $option)
                            <option value="{{ $option->value }}">{{ __('ui.exams.kinds.'.$option->value) }}</option>
                        @endforeach
                    </select>
                </div>
                <x-ui.field name="name" :label="__('ui.exams.name')" wire:model="name" :error="$errors->first('name')" />
                <div>
                    <label for="scheme" class="block text-sm font-semibold">{{ __('ui.exams.scheme') }}</label>
                    <select id="scheme" wire:model="scheme" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                        <option value="">{{ __('ui.grading.choose_template') }}</option>
                        @foreach ($schemes as $option)
                            <option value="{{ $option->id }}">{{ $option->name }} ({{ __('ui.grading.version', ['number' => $option->version]) }})</option>
                        @endforeach
                    </select>
                    @error('grading_scheme_id') <p class="mt-1 text-sm font-semibold">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2"><x-ui.button type="submit">{{ __('ui.exams.create') }}</x-ui.button></div>
            </form>
        @endif
    </x-ui.card>
</div>
