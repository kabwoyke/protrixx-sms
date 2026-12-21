<div class="mx-auto w-full max-w-3xl space-y-6">
    <div class="space-y-1">
        <a href="{{ route('national-results.index') }}" wire:navigate class="inline-flex min-h-11 items-center font-semibold text-primary-700 underline">{{ __('ui.national.title') }}</a>
        <h1 class="text-2xl font-bold">{{ __('ui.national.progress') }}</h1>
        <p class="text-muted">{{ $learner->fullName() }} · {{ $learner->admission_no }}</p>
    </div>

    <x-ui.card class="space-y-2">
        <h2 class="font-semibold">{{ __('ui.national.school_marks') }}</h2>
        <p class="text-sm text-muted">{{ __('ui.national.school_marks_help') }}</p>
        @if ($history === [])
            <p>{{ __('ui.national.no_marks') }}</p>
        @else
            <table class="w-full text-sm">
                <thead><tr class="text-left"><th class="py-1">{{ __('ui.national.columns.year') }}</th><th>{{ __('ui.assessments.subject') }}</th><th class="text-right">{{ __('ui.national.mean') }}</th><th class="text-right">{{ __('ui.national.marks') }}</th></tr></thead>
                <tbody>
                    @foreach ($history as $row)
                        <tr class="border-t border-edge-subtle"><td class="py-1">{{ $row['year'] }} · {{ $row['level_name'] }}</td><td>{{ $row['subject'] }}</td><td class="text-right">{{ $row['percent'] }}%</td><td class="text-right">{{ $row['marks'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-ui.card>

    <x-ui.card class="space-y-2">
        <h2 class="font-semibold">{{ __('ui.national.estimate') }}</h2>
        @if ($current === null)
            <p>{{ __('ui.national.no_scheme') }}</p>
        @else
            <p role="note" class="text-sm font-semibold">{{ __('ui.national.estimate_warning') }}</p>
            <label for="scheme" class="block text-sm font-semibold">{{ __('ui.assessments.scheme') }}</label>
            <select id="scheme" wire:model.live="scheme" class="mt-1.5 block w-full rounded-lg border border-edge bg-surface-raised px-3.5 py-2.5">
                @foreach ($schemes as $option)
                    <option value="{{ $option->id }}">{{ $option->name }} ({{ __('ui.grading.version', ['number' => $option->version]) }})</option>
                @endforeach
            </select>
            @forelse ($estimate ?? [] as $row)
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-edge-subtle py-2">
                    <div>
                        <p class="font-semibold">{{ $row['subject'] }}</p>
                        <p class="text-sm text-muted">KJSEA {{ $row['kjsea'] ?? '–' }} · SBA {{ $row['sba'] ?? '–' }} · KPSEA {{ $row['kpsea'] ?? '–' }}</p>
                    </div>
                    <p class="font-semibold">
                        @if ($row['band'] !== null) {{ $row['band'] }} ({{ $row['score'] }})
                        @else <span class="text-muted">{{ __('ui.national.incomplete', ['parts' => strtoupper(implode(', ', $row['missing']))]) }}</span>
                        @endif
                    </p>
                </div>
            @empty
                <p>{{ __('ui.national.no_marks') }}</p>
            @endforelse
        @endif
    </x-ui.card>
</div>
