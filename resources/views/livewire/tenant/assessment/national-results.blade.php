<div class="mx-auto w-full max-w-3xl space-y-6">
    <div class="space-y-1">
        <a href="{{ route('assessments.index') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.assessments.title') }}</a>
        <h1 class="text-2xl font-bold">{{ __('ui.national.title') }}</h1>
        <p class="text-muted">{{ __('ui.national.intro') }}</p>
    </div>

    <x-ui.card>
        <form wire:submit="save" class="grid gap-4 sm:grid-cols-2" novalidate>
            <p class="font-semibold sm:col-span-2">{{ __('ui.national.add') }}</p>
            <x-ui.field name="admission_no" :label="__('ui.national.columns.admission_no')" wire:model="form.admission_no" />
            <div>
                <label for="exam" class="block text-sm font-semibold">{{ __('ui.national.columns.exam') }}</label>
                <select id="exam" wire:model="form.exam" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                    @foreach ($exams as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <x-ui.field name="year" type="number" :label="__('ui.national.columns.year')" wire:model="form.year" />
            <x-ui.field name="subject" :label="__('ui.national.columns.subject')" wire:model="form.subject" />
            <x-ui.field name="level" :label="__('ui.national.columns.level')" wire:model="form.level" />
            <x-ui.field name="score" :label="__('ui.national.columns.score')" wire:model="form.score" inputmode="decimal" />
            @error('form') <p role="alert" class="font-semibold text-danger sm:col-span-2">{{ $message }}</p> @enderror
            <div class="flex items-center gap-3 sm:col-span-2">
                <x-ui.button type="submit">{{ __('ui.ratings.save') }}</x-ui.button>
                <p role="status" class="font-semibold">{{ session('status') }}</p>
            </div>
        </form>
    </x-ui.card>

    <x-ui.card class="space-y-3">
        <p class="font-semibold">{{ __('ui.national.import') }}</p>
        <p class="text-sm text-muted">{{ __('ui.national.import_help') }}</p>
        <a href="{{ route('national-results.template') }}" class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.national.template') }}</a>
        <input type="file" accept=".csv" wire:model="file" aria-label="{{ __('ui.national.import') }}" class="block w-full">
        @error('file') <p role="alert" class="font-semibold text-danger">{{ $message }}</p> @enderror
        @php($counts = collect($report)->countBy('status'))
        <div class="flex flex-wrap gap-2">
            <x-ui.button type="button" variant="secondary" wire:click="check" wire:loading.attr="disabled">{{ __('ui.national.check') }}</x-ui.button>
            @if (! $imported && ($counts->get('new', 0) + $counts->get('update', 0)) > 0)
                <x-ui.button type="button" wire:click="import" wire:loading.attr="disabled">{{ __('ui.national.apply', ['count' => $counts->get('new', 0) + $counts->get('update', 0)]) }}</x-ui.button>
            @endif
        </div>
        @if ($report !== [])
            <p role="status">{{ __($imported ? 'ui.national.done' : 'ui.national.summary', ['new' => $counts->get('new', 0), 'update' => $counts->get('update', 0), 'same' => $counts->get('same', 0), 'error' => $counts->get('error', 0)]) }}</p>
            <ul class="max-h-64 overflow-y-auto text-sm">
                @foreach (collect($report)->whereIn('status', ['update', 'error']) as $row)
                    <li wire:key="row-{{ $row['row'] }}">
                        <span class="font-semibold">{{ __('ui.imports.row', ['number' => $row['row']]) }}</span>
                        {{ $row['admission_no'] }} · {{ $row['subject'] }}: {{ $row['status'] === 'error' ? $row['error'] : __('ui.national.will_replace') }}
                    </li>
                @endforeach
            </ul>
        @endif
    </x-ui.card>

    <div>
        <label for="search" class="block text-sm font-semibold">{{ __('ui.national.search') }}</label>
        <input id="search" type="search" wire:model.live.debounce.400ms="search" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
    </div>
    <ul class="space-y-2">
        @forelse ($results as $result)
            <li wire:key="result-{{ $result->id }}">
                <x-ui.card class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-semibold">{{ $result->learner->fullName() }} · {{ $result->learner->admission_no }}</p>
                        <p class="text-sm text-muted">{{ $result->exam->label() }} {{ $result->year }} · {{ $result->subject }} · {{ $result->level }} @if ($result->score !== null) ({{ $result->score }}%) @endif</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('progress.show', $result->learner_id) }}" wire:navigate class="inline-flex min-h-11 items-center px-1 font-semibold text-primary-700 underline">{{ __('ui.national.progress') }}</a>
                        <x-ui.button type="button" variant="secondary" wire:click="delete('{{ $result->id }}')" wire:confirm="{{ __('ui.national.delete_warning') }}">{{ __('ui.assessments.delete') }}</x-ui.button>
                    </div>
                </x-ui.card>
            </li>
        @empty
            <li><x-ui.card>{{ __('ui.national.empty') }}</x-ui.card></li>
        @endforelse
    </ul>
    {{ $results->links() }}
</div>
